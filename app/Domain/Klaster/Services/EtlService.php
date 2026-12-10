<?php

namespace App\Domain\Klaster\Services;

use App\Domain\Core\Services\AuditService;
use App\Domain\Core\Services\PdpPrivacyService;
use App\Domain\Distribusi\NodeHealth;
use App\Domain\Klaster\Models\EtlSyncLog;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class EtlService
{
    public function __construct(
        private readonly NodeHealth $nodeHealth,
        private readonly PdpPrivacyService $pdp,
        private readonly AuditService $audit
    ) {}

    /**
     * Ekstrak fitur siswa per semester ke Node 4 Analitik dengan ID ter-pseudonimisasi (UU PDP).
     */
    public function syncSiswaFeatures(string $semesterUlid): array
    {
        if (! $this->nodeHealth->isAvailable('akademik')) {
            throw new RuntimeException('Node 2 (Akademik) sedang offline; ETL siswa tidak dapat dijalankan.');
        }
        if (! $this->nodeHealth->isAvailable('analitik')) {
            throw new RuntimeException('Node 4 (Analitik) sedang offline; target fitur tidak tersedia.');
        }

        $start = microtime(true);
        $now = now();
        $akad = DB::connection('akademik');
        $analitik = DB::connection('analitik');

        $kompetensiMap = $akad->table('kompetensi_replika')->pluck('kode', 'ulid');

        $siswas = $akad->table('siswa')
            ->whereNull('deleted_at')
            ->where('status', 'aktif')
            ->select(['ulid', 'kompetensi_keahlian_ulid'])
            ->get();

        // Cari semester sebelumnya (jika ada) untuk menghitung tren nilai
        $currentSemester = $akad->table('semester_replika')->where('ulid', $semesterUlid)->first();
        $prevSemester = null;
        if ($currentSemester) {
            $prevSemester = $akad->table('semester_replika')
                ->where('tanggal_mulai', '<', $currentSemester->tanggal_mulai)
                ->orderByDesc('tanggal_mulai')
                ->first();
        }

        // Agregasi nilai semester aktif per siswa
        $nilaiRows = $akad->table('nilai')
            ->where('semester_ulid', $semesterUlid)
            ->select(['siswa_ulid', 'mapel_ref_ulid', 'jenis', 'skor', 'kkm'])
            ->get()
            ->groupBy('siswa_ulid');

        $prevNilaiMap = collect();
        if ($prevSemester) {
            $prevNilaiMap = $akad->table('nilai')
                ->where('semester_ulid', $prevSemester->ulid)
                ->groupBy('siswa_ulid')
                ->selectRaw('siswa_ulid, AVG(skor) as avg_skor')
                ->pluck('avg_skor', 'siswa_ulid');
        }

        // Agregasi presensi semester aktif per siswa
        $presensiStats = $akad->table('presensi')
            ->where('semester_ulid', $semesterUlid)
            ->groupBy('siswa_ulid')
            ->selectRaw("siswa_ulid, COUNT(*) as total_hari, SUM(CASE WHEN status = 'H' THEN 1 ELSE 0 END) as hadir_count, SUM(CASE WHEN status = 'A' THEN 1 ELSE 0 END) as alpa_count")
            ->get()
            ->keyBy('siswa_ulid');

        $batch = [];
        foreach ($siswas as $siswa) {
            $nilaiSiswa = $nilaiRows->get($siswa->ulid, collect());
            $skorList = $nilaiSiswa->pluck('skor')->map(fn ($v) => (float) $v)->all();

            $rataNilai = ! empty($skorList) ? array_sum($skorList) / count($skorList) : 0.0;
            $stdDev = $this->stdDev($skorList, $rataNilai);

            $prevAvg = $prevNilaiMap->get($siswa->ulid);
            $tren = $prevAvg !== null ? ($rataNilai - (float) $prevAvg) : 0.0;

            $praktikList = $nilaiSiswa->where('jenis', 'praktik')->pluck('skor')->map(fn ($v) => (float) $v)->all();
            $nilaiPraktik = ! empty($praktikList) ? array_sum($praktikList) / count($praktikList) : $rataNilai;

            // Jumlah mapel yang rata-rata nilainya di bawah KKM
            $mapelBawahKkm = $nilaiSiswa->groupBy('mapel_ref_ulid')
                ->filter(function ($items) {
                    $avg = $items->avg('skor');
                    $kkm = $items->first()->kkm ?? 75;

                    return $avg < $kkm;
                })
                ->count();

            $pres = $presensiStats->get($siswa->ulid);
            $totalHari = $pres ? (int) $pres->total_hari : 0;
            $persenHadir = $totalHari > 0 ? (((int) $pres->hadir_count) / $totalHari) * 100.0 : 100.0;
            $jumlahAlpa = $pres ? (int) $pres->alpa_count : 0;

            $batch[] = [
                'pseudonim_id' => $this->pdp->pseudonymize($siswa->ulid),
                'semester_ulid' => $semesterUlid,
                'kompetensi_kode' => $kompetensiMap->get($siswa->kompetensi_keahlian_ulid),
                'rata_nilai' => round($rataNilai, 2),
                'std_dev_nilai' => round($stdDev, 2),
                'tren_nilai' => round($tren, 2),
                'persen_hadir' => round($persenHadir, 2),
                'jumlah_alpa' => $jumlahAlpa,
                'mapel_bawah_kkm' => $mapelBawahKkm,
                'nilai_praktik_rata' => round($nilaiPraktik, 2),
                'data_as_of' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $analitik->transaction(function () use ($analitik, $semesterUlid, $batch) {
            $analitik->table('fitur_klaster_siswa')->where('semester_ulid', $semesterUlid)->delete();
            foreach (array_chunk($batch, 500) as $chunk) {
                $analitik->table('fitur_klaster_siswa')->insert($chunk);
            }
        });

        $durationMs = round((microtime(true) - $start) * 1000, 2);
        EtlSyncLog::create([
            'domain' => 'siswa',
            'records_processed' => count($batch),
            'data_as_of' => $now,
            'duration_ms' => $durationMs,
            'status' => 'berhasil',
            'notes' => "ETL fitur siswa semester {$semesterUlid} selesai dengan pseudonimisasi UU PDP.",
        ]);

        $this->audit->record('etl_sync', 'analitik', 'fitur_klaster_siswa', $semesterUlid, 'ETL ' . count($batch) . ' fitur siswa (pseudonim) ke Node 4');

        return [
            'domain' => 'siswa',
            'records' => count($batch),
            'duration_ms' => $durationMs,
            'data_as_of' => $now->toDateTimeString(),
        ];
    }

    /**
     * Ekstrak fitur aset/sarpras dari Node 3 ke Node 4 Analitik.
     */
    public function syncSarprasFeatures(): array
    {
        if (! $this->nodeHealth->isAvailable('sarpras')) {
            throw new RuntimeException('Node 3 (Sarpras) sedang offline; ETL sarpras tidak dapat dijalankan.');
        }
        if (! $this->nodeHealth->isAvailable('analitik')) {
            throw new RuntimeException('Node 4 (Analitik) sedang offline; target fitur tidak tersedia.');
        }

        $start = microtime(true);
        $now = now();
        $currentYear = (int) $now->year;
        $sinceDate = $now->copy()->subMonths(12)->toDateString();

        $sarpras = DB::connection('sarpras');
        $analitik = DB::connection('analitik');

        $ruangs = $sarpras->table('ruang')->whereNull('deleted_at')->get()->keyBy('ulid');
        $kategoris = $sarpras->table('kategori_aset')->whereNull('deleted_at')->orderBy('kode')->get()->values();
        $kategoriIndexMap = [];
        foreach ($kategoris as $idx => $kat) {
            $kategoriIndexMap[$kat->ulid] = $idx + 1;
        }

        $asets = $sarpras->table('aset')->whereNull('deleted_at')->where('status', '!=', 'dihapus')->get();

        // Skor kondisi terakhir per aset
        $kondisiAll = $sarpras->table('kondisi_aset')->orderByDesc('tanggal')->orderByDesc('id')->get();
        $latestKondisi = [];
        $rusak12Bln = [];
        foreach ($kondisiAll as $k) {
            if (! isset($latestKondisi[$k->aset_ulid])) {
                $latestKondisi[$k->aset_ulid] = (int) $k->skor_kondisi;
            }
            if ($k->tanggal >= $sinceDate && (int) $k->skor_kondisi <= 2) {
                $rusak12Bln[$k->aset_ulid] = ($rusak12Bln[$k->aset_ulid] ?? 0) + 1;
            }
        }

        // Biaya pemeliharaan & kerusakan korektif 12 bulan terakhir
        $pemeliharaanStats = $sarpras->table('pemeliharaan')
            ->groupBy('aset_ulid')
            ->selectRaw("aset_ulid, SUM(biaya) as total_biaya, SUM(CASE WHEN jenis = 'korektif' AND tanggal >= ? THEN 1 ELSE 0 END) as korektif_12bln", [$sinceDate])
            ->get()
            ->keyBy('aset_ulid');

        $batch = [];
        foreach ($asets as $aset) {
            $ruang = $ruangs->get($aset->ruang_ulid);
            $utilisasi = 0.5;
            if ($ruang && (float) $ruang->jam_tersedia_mingguan > 0) {
                $utilisasi = min(1.0, ((float) $ruang->jam_terpakai_mingguan) / ((float) $ruang->jam_tersedia_mingguan));
            }

            $pem = $pemeliharaanStats->get($aset->ulid);
            $jumlahRusak = ($rusak12Bln[$aset->ulid] ?? 0) + ($pem ? (int) $pem->korektif_12bln : 0);

            $batch[] = [
                'aset_ulid' => $aset->ulid,
                'kode_aset' => $aset->kode,
                'nama_aset' => $aset->nama,
                'ruang_nama' => $ruang?->nama ?? '-',
                'umur_aset' => max(0, $currentYear - (int) $aset->tahun_perolehan),
                'skor_kondisi_terakhir' => $latestKondisi[$aset->ulid] ?? ($aset->status === 'rusak' ? 2 : 4),
                'jumlah_rusak_12bln' => $jumlahRusak,
                'total_biaya_pemeliharaan' => $pem ? round((float) $pem->total_biaya, 2) : 0.0,
                'tingkat_utilisasi' => round($utilisasi, 4),
                'kategori_encoded' => $kategoriIndexMap[$aset->kategori_ulid] ?? 1,
                'is_alat_praktik' => (bool) $aset->is_alat_praktik,
                'data_as_of' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $analitik->transaction(function () use ($analitik, $batch) {
            $analitik->table('fitur_klaster_sarpras')->delete();
            foreach (array_chunk($batch, 500) as $chunk) {
                $analitik->table('fitur_klaster_sarpras')->insert($chunk);
            }
        });

        $durationMs = round((microtime(true) - $start) * 1000, 2);
        EtlSyncLog::create([
            'domain' => 'sarpras',
            'records_processed' => count($batch),
            'data_as_of' => $now,
            'duration_ms' => $durationMs,
            'status' => 'berhasil',
            'notes' => 'ETL fitur sarpras ke Node 4 selesai.',
        ]);

        $this->audit->record('etl_sync', 'analitik', 'fitur_klaster_sarpras', 'all', 'ETL ' . count($batch) . ' fitur aset sarpras ke Node 4');

        return [
            'domain' => 'sarpras',
            'records' => count($batch),
            'duration_ms' => $durationMs,
            'data_as_of' => $now->toDateTimeString(),
        ];
    }

    private function stdDev(array $values, float $mean): float
    {
        $n = count($values);
        if ($n <= 1) {
            return 0.0;
        }
        $sumSq = 0.0;
        foreach ($values as $v) {
            $sumSq += ($v - $mean) ** 2;
        }

        return sqrt($sumSq / $n);
    }
}
