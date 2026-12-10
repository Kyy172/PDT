<?php

namespace App\Domain\Akademik\Services;

use App\Domain\Akademik\Models\Guru;
use App\Domain\Akademik\Models\Jadwal;
use App\Domain\Akademik\Models\KeanggotaanRombel;
use App\Domain\Akademik\Models\Nilai;
use App\Domain\Akademik\Models\PklPenempatan;
use App\Domain\Akademik\Models\Presensi;
use App\Domain\Akademik\Models\Rombel;
use App\Domain\Akademik\Models\Siswa;
use App\Domain\Akademik\Models\UjiKompetensi;
use App\Domain\Core\Services\AuditService;
use App\Domain\Core\Services\PdpPrivacyService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AkademikService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PdpPrivacyService $pdp
    ) {}

    public function getLocalReplicas(): array
    {
        $conn = DB::connection('akademik');

        return [
            'tahun_ajaran' => $conn->table('tahun_ajaran_replika')->whereNull('deleted_at')->orderByDesc('is_aktif')->orderByDesc('kode')->get(),
            'semester' => $conn->table('semester_replika')->whereNull('deleted_at')->orderByDesc('is_aktif')->orderByDesc('kode')->get(),
            'kelas_ref' => $conn->table('kelas_ref_replika')->whereNull('deleted_at')->where('is_active', true)->orderBy('tingkat')->orderBy('kode')->get(),
            'mapel_ref' => $conn->table('mapel_ref_replika')->whereNull('deleted_at')->where('is_active', true)->orderBy('kode')->get(),
            'kompetensi' => $conn->table('kompetensi_replika')->whereNull('deleted_at')->where('is_active', true)->orderBy('kode')->get(),
            'ruang_ref' => $conn->table('ruang_ref')->whereNull('deleted_at')->orderBy('kode')->get(),
        ];
    }

    public function createSiswa(array $data): Siswa
    {
        $siswa = Siswa::create($data);
        $this->audit->record('create', 'akademik', 'siswa', $siswa->ulid, "Tambah siswa {$siswa->nis} - {$siswa->nama}");

        return $siswa;
    }

    public function updateSiswa(Siswa $siswa, array $data): Siswa
    {
        $old = ['nama' => $siswa->nama, 'status' => $siswa->status, 'kompetensi_keahlian_ulid' => $siswa->kompetensi_keahlian_ulid];
        $siswa->update($data);
        $this->audit->record('update', 'akademik', 'siswa', $siswa->ulid, "Ubah data siswa {$siswa->nis}", $old, $siswa->only(['nama', 'status', 'kompetensi_keahlian_ulid']));

        return $siswa->fresh();
    }

    public function deleteSiswa(Siswa $siswa): void
    {
        $siswa->update(['status' => 'nonaktif']);
        $siswa->delete();
        $this->audit->record('soft_delete', 'akademik', 'siswa', $siswa->ulid, "Nonaktifkan/soft-delete siswa {$siswa->nis} (UU PDP)");
    }

    public function maskSiswaAttributes(Siswa $siswa): array
    {
        return [
            'nik_masked' => $this->pdp->maskText($siswa->nik_encrypted, 4, 3),
            'kontak_masked' => $this->pdp->maskPhone($siswa->kontak_ortu_encrypted),
            'alamat_masked' => $this->pdp->maskText($siswa->alamat_encrypted, 6, 4),
        ];
    }

    public function createGuru(array $data): Guru
    {
        $guru = Guru::create($data);
        $this->audit->record('create', 'akademik', 'guru', $guru->ulid, "Tambah guru {$guru->nip} - {$guru->nama}");

        return $guru;
    }

    public function createRombel(array $data): Rombel
    {
        $rombel = Rombel::create($data);
        $this->audit->record('create', 'akademik', 'rombel', $rombel->ulid, "Tambah rombel {$rombel->nama}");

        return $rombel;
    }

    public function assignSiswaToRombel(string $rombelUlid, string $siswaUlid, string $tahunAjaranUlid): KeanggotaanRombel
    {
        return KeanggotaanRombel::updateOrCreate(
            ['rombel_ulid' => $rombelUlid, 'siswa_ulid' => $siswaUlid],
            ['tahun_ajaran_ulid' => $tahunAjaranUlid, 'status' => 'aktif']
        );
    }

    public function createJadwal(array $data): Jadwal
    {
        // Validasi terhadap ruang_ref lokal (Alur 2 PRD: cepat, tanpa query lintas node!)
        $ruangRef = DB::connection('akademik')->table('ruang_ref')
            ->where('ulid', $data['ruang_ref_ulid'])
            ->whereNull('deleted_at')
            ->first();

        if (! $ruangRef) {
            throw new InvalidArgumentException('Ruang belum tersinkronisasi di ruang_ref Node Akademik.');
        }

        if ($ruangRef->status !== 'aktif') {
            throw new InvalidArgumentException("Ruang {$ruangRef->nama} sedang berstatus '{$ruangRef->status}' dan tidak dapat dijadwalkan.");
        }

        $bentrok = Jadwal::query()
            ->where('semester_ulid', $data['semester_ulid'])
            ->where('hari', $data['hari'])
            ->where('ruang_ref_ulid', $data['ruang_ref_ulid'])
            ->where('jam_mulai', '<', $data['jam_selesai'])
            ->where('jam_selesai', '>', $data['jam_mulai'])
            ->exists();

        if ($bentrok) {
            throw new InvalidArgumentException("Jadwal bentrok di ruang {$ruangRef->nama} pada hari {$data['hari']}.");
        }

        $jadwal = Jadwal::create($data);
        $this->audit->record('create', 'akademik', 'jadwal', $jadwal->ulid, "Tambah jadwal {$jadwal->hari} {$jadwal->jam_mulai}-{$jadwal->jam_selesai}");

        return $jadwal;
    }

    public function resolveJadwalReview(Jadwal $jadwal, ?string $newRuangRefUlid = null): Jadwal
    {
        $updates = ['perlu_tinjauan' => false, 'catatan_tinjauan' => null];
        if ($newRuangRefUlid) {
            $updates['ruang_ref_ulid'] = $newRuangRefUlid;
        }
        $jadwal->update($updates);
        $this->audit->record('resolve_review', 'akademik', 'jadwal', $jadwal->ulid, 'Tinjauan jadwal diselesaikan');

        return $jadwal->fresh();
    }

    public function recordNilai(array $data): Nilai
    {
        if (empty($data['kkm'])) {
            $mapel = DB::connection('akademik')->table('mapel_ref_replika')->where('ulid', $data['mapel_ref_ulid'])->first();
            $data['kkm'] = $mapel->kkm ?? 75;
        }

        $nilai = Nilai::create($data);
        $this->audit->record('create', 'akademik', 'nilai', $nilai->ulid, "Input nilai {$nilai->jenis} skor {$nilai->skor}");

        return $nilai;
    }

    public function recordPresensi(array $data): Presensi
    {
        $presensi = Presensi::updateOrCreate(
            ['siswa_ulid' => $data['siswa_ulid'], 'tanggal' => $data['tanggal']],
            [
                'semester_ulid' => $data['semester_ulid'],
                'tahun_ajaran_ulid' => $data['tahun_ajaran_ulid'],
                'status' => $data['status'],
                'keterangan' => $data['keterangan'] ?? null,
            ]
        );
        $this->audit->record('upsert', 'akademik', 'presensi', $presensi->ulid, "Catat presensi {$data['tanggal']} ({$data['status']})");

        return $presensi;
    }

    public function createPkl(array $data): PklPenempatan
    {
        $pkl = PklPenempatan::create($data);
        $this->audit->record('create', 'akademik', 'pkl_penempatan', $pkl->ulid, "Catat penempatan PKL {$pkl->nama_dudi}");

        return $pkl;
    }

    public function createUjiKompetensi(array $data): UjiKompetensi
    {
        $data['predikat'] = ((float) $data['skor']) >= 75 ? 'Kompeten' : 'Belum Kompeten';
        $ukom = UjiKompetensi::create($data);
        $this->audit->record('create', 'akademik', 'uji_kompetensi', $ukom->ulid, "Catat uji kompetensi {$ukom->skema_sertifikasi} ({$ukom->predikat})");

        return $ukom;
    }

    public function rekapNilaiPerMapel(string $semesterUlid): Collection
    {
        return DB::connection('akademik')
            ->table('nilai as n')
            ->leftJoin('mapel_ref_replika as m', 'm.ulid', '=', 'n.mapel_ref_ulid')
            ->where('n.semester_ulid', $semesterUlid)
            ->groupBy('n.mapel_ref_ulid', 'm.kode', 'm.nama', 'm.kkm')
            ->selectRaw('n.mapel_ref_ulid, COALESCE(m.kode, "-") as kode, COALESCE(m.nama, "Mapel") as nama, COALESCE(m.kkm, 75) as kkm, COUNT(*) as jumlah_nilai, ROUND(AVG(n.skor), 2) as rata_skor, SUM(CASE WHEN n.skor < n.kkm THEN 1 ELSE 0 END) as dibawah_kkm')
            ->orderBy('kode')
            ->get();
    }
}
