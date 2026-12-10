<?php

namespace App\Domain\Klaster\Services;

use App\Domain\Core\Services\AuditService;
use App\Domain\Core\Services\PdpPrivacyService;
use App\Domain\Distribusi\NodeHealth;
use App\Domain\Klaster\Models\FiturKlasterSarpras;
use App\Domain\Klaster\Models\FiturKlasterSiswa;
use App\Domain\Klaster\Models\KlasterCentroid;
use App\Domain\Klaster\Models\KlasterHasil;
use App\Domain\Klaster\Models\KlasterLabel;
use App\Domain\Klaster\Models\KlasterRun;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class KlasterService
{
    public function __construct(
        private readonly EtlService $etl,
        private readonly PhpKMeansFallbackService $phpFallback,
        private readonly NodeHealth $nodeHealth,
        private readonly PdpPrivacyService $pdp,
        private readonly AuditService $audit
    ) {}

    public function runSiswaClustering(string $semesterUlid, ?int $k = null, bool $autoK = true, bool $refreshEtl = true): KlasterRun
    {
        if (! $this->nodeHealth->isAvailable('analitik')) {
            throw new RuntimeException('Node 4 (Analitik) sedang offline. Operasi klasterisasi ditolak.');
        }

        if ($refreshEtl) {
            if (! $this->nodeHealth->isAvailable('akademik')) {
                throw new RuntimeException('Node 2 (Akademik) sedang offline sehingga klasterisasi siswa dengan sinkronisasi terbaru ditolak.');
            }
            $this->etl->syncSiswaFeatures($semesterUlid);
        }

        $rows = FiturKlasterSiswa::query()
            ->where('semester_ulid', $semesterUlid)
            ->orderBy('id')
            ->get();

        if ($rows->count() < 3) {
            throw new RuntimeException('Minimal 3 data siswa pada semester ini dibutuhkan untuk klasterisasi.');
        }

        $featureNames = ['rata_nilai', 'std_dev_nilai', 'tren_nilai', 'persen_hadir', 'jumlah_alpa', 'mapel_bawah_kkm', 'nilai_praktik_rata'];
        $ids = [];
        $matrix = [];
        $snapshotMap = [];

        foreach ($rows as $row) {
            $ids[] = $row->pseudonim_id;
            $vec = [
                (float) $row->rata_nilai,
                (float) $row->std_dev_nilai,
                (float) $row->tren_nilai,
                (float) $row->persen_hadir,
                (float) $row->jumlah_alpa,
                (float) $row->mapel_bawah_kkm,
                (float) $row->nilai_praktik_rata,
            ];
            $matrix[] = $vec;
            $snapshotMap[$row->pseudonim_id] = array_combine($featureNames, $vec) + ['kompetensi_kode' => $row->kompetensi_kode];
        }

        $run = KlasterRun::create([
            'domain' => 'siswa',
            'semester_ulid' => $semesterUlid,
            'algoritma' => 'kmeans',
            'engine' => 'pending',
            'k' => $k ?? 3,
            'auto_k' => $autoK,
            'sample_count' => count($ids),
            'parameter_json' => ['feature_names' => $featureNames, 'k' => $k, 'auto_k' => $autoK],
            'status' => 'running',
            'data_as_of' => $rows->max('data_as_of') ?? now(),
            'started_at' => now(),
        ]);

        try {
            $result = $this->executeEngine($ids, $matrix, $featureNames, $k, $autoK);
            $this->persistRunResult($run, $result, $snapshotMap, null);
            $this->cacheLatestSummary('siswa', $run->fresh(['centroids', 'labels']));
            $this->audit->record('cluster_run', 'analitik', 'klaster_run', $run->ulid, "Jalankan klasterisasi siswa (k={$result['k']}, silhouette={$result['silhouette']}, engine={$result['engine']})");

            return $run->fresh(['centroids', 'labels']);
        } catch (Throwable $e) {
            $run->update(['status' => 'failed', 'error_message' => $e->getMessage(), 'finished_at' => now()]);
            throw $e;
        }
    }

    public function runSarprasClustering(?int $k = null, bool $autoK = true, bool $refreshEtl = true): KlasterRun
    {
        if (! $this->nodeHealth->isAvailable('analitik')) {
            throw new RuntimeException('Node 4 (Analitik) sedang offline. Operasi klasterisasi ditolak.');
        }

        if ($refreshEtl) {
            if (! $this->nodeHealth->isAvailable('sarpras')) {
                throw new RuntimeException('Node 3 (Sarpras) sedang offline sehingga klasterisasi sarpras ditolak.');
            }
            $this->etl->syncSarprasFeatures();
        }

        $rows = FiturKlasterSarpras::query()->orderBy('id')->get();
        if ($rows->count() < 3) {
            throw new RuntimeException('Minimal 3 data aset sarpras dibutuhkan untuk klasterisasi.');
        }

        $featureNames = ['umur_aset', 'skor_kondisi_terakhir', 'jumlah_rusak_12bln', 'total_biaya_pemeliharaan', 'tingkat_utilisasi', 'kategori_encoded'];
        $ids = [];
        $matrix = [];
        $snapshotMap = [];
        $ruleBasedMap = [];
        $ruleSummary = ['Prioritas Tinggi' => 0, 'Prioritas Sedang' => 0, 'Prioritas Rendah' => 0];

        foreach ($rows as $row) {
            $ids[] = $row->aset_ulid;
            $vec = [
                (float) $row->umur_aset,
                (float) $row->skor_kondisi_terakhir,
                (float) $row->jumlah_rusak_12bln,
                (float) $row->total_biaya_pemeliharaan,
                (float) $row->tingkat_utilisasi,
                (float) $row->kategori_encoded,
            ];
            $matrix[] = $vec;
            $snapshotMap[$row->aset_ulid] = array_combine($featureNames, $vec) + [
                'kode_aset' => $row->kode_aset,
                'nama_aset' => $row->nama_aset,
                'ruang_nama' => $row->ruang_nama,
                'is_alat_praktik' => $row->is_alat_praktik,
            ];

            $rb = $this->ruleBasedSarprasPriority($row);
            $ruleBasedMap[$row->aset_ulid] = $rb;
            $ruleSummary[$rb]++;
        }

        $run = KlasterRun::create([
            'domain' => 'sarpras',
            'semester_ulid' => null,
            'algoritma' => 'kmeans',
            'engine' => 'pending',
            'k' => $k ?? 3,
            'auto_k' => $autoK,
            'sample_count' => count($ids),
            'rule_based_summary_json' => $ruleSummary,
            'parameter_json' => ['feature_names' => $featureNames, 'k' => $k, 'auto_k' => $autoK],
            'status' => 'running',
            'data_as_of' => $rows->max('data_as_of') ?? now(),
            'started_at' => now(),
        ]);

        try {
            $result = $this->executeEngine($ids, $matrix, $featureNames, $k, $autoK);
            $this->persistRunResult($run, $result, $snapshotMap, $ruleBasedMap);
            $this->cacheLatestSummary('sarpras', $run->fresh(['centroids', 'labels']));
            $this->audit->record('cluster_run', 'analitik', 'klaster_run', $run->ulid, "Jalankan klasterisasi sarpras (k={$result['k']}, silhouette={$result['silhouette']}, engine={$result['engine']})");

            return $run->fresh(['centroids', 'labels']);
        } catch (Throwable $e) {
            $run->update(['status' => 'failed', 'error_message' => $e->getMessage(), 'finished_at' => now()]);
            throw $e;
        }
    }

    public function saveLabel(string $runUlid, int $klasterNo, string $label, ?string $deskripsi = null, ?string $rekomendasi = null): KlasterLabel
    {
        $record = KlasterLabel::updateOrCreate(
            ['run_ulid' => $runUlid, 'klaster_no' => $klasterNo],
            [
                'label' => $label,
                'deskripsi' => $deskripsi,
                'rekomendasi_tindakan' => $rekomendasi,
                'ditetapkan_oleh' => Auth::user()?->name ?? 'Operator',
                'ditetapkan_at' => now(),
            ]
        );

        $this->audit->record('label_cluster', 'analitik', 'klaster_label', "{$runUlid}:{$klasterNo}", "Tetapkan label klaster #{$klasterNo} = '{$label}'");

        return $record;
    }

    /**
     * Resolusi pseudonim ke identitas siswa asli hanya dilakukan di memori Laravel untuk peran berwenang (UU PDP).
     */
    public function resolveSiswaIdentityMap(): array
    {
        if (! $this->nodeHealth->isAvailable('akademik')) {
            return [];
        }

        $map = [];
        $siswas = DB::connection('akademik')
            ->table('siswa')
            ->whereNull('deleted_at')
            ->select(['ulid', 'nis', 'nama', 'kompetensi_keahlian_ulid'])
            ->get();

        foreach ($siswas as $s) {
            $map[$this->pdp->pseudonymize($s->ulid)] = [
                'ulid' => $s->ulid,
                'nis' => $s->nis,
                'nama' => $s->nama,
                'kompetensi_keahlian_ulid' => $s->kompetensi_keahlian_ulid,
            ];
        }

        return $map;
    }

    public function getCachedFallback(string $domain): ?array
    {
        return Cache::get("klaster:latest_summary:{$domain}");
    }

    private function executeEngine(array $ids, array $matrix, array $featureNames, ?int $k, bool $autoK): array
    {
        $engineMode = config('distribution.klaster.engine', 'auto');

        if (in_array($engineMode, ['auto', 'python'], true)) {
            try {
                $url = rtrim((string) config('distribution.klaster.service_url'), '/') . '/cluster';
                $timeout = (int) config('distribution.klaster.timeout', 30);

                $response = Http::timeout($timeout)->post($url, [
                    'ids' => $ids,
                    'features' => $matrix,
                    'feature_names' => $featureNames,
                    'k' => $k,
                    'auto_k' => $autoK,
                    'min_k' => 2,
                    'max_k' => 6,
                ]);

                if ($response->successful()) {
                    return $response->json();
                }

                if ($engineMode === 'python') {
                    throw new RuntimeException('Layanan Python klaster-service mengembalikan error: ' . $response->body());
                }
            } catch (Throwable $e) {
                if ($engineMode === 'python') {
                    throw $e;
                }
                // Engine = auto -> lanjut ke fallback PHP native
            }
        }

        return $this->phpFallback->cluster($ids, $matrix, $featureNames, $k, $autoK, 2, 6);
    }

    private function persistRunResult(KlasterRun $run, array $result, array $snapshotMap, ?array $ruleBasedMap): void
    {
        $minWarning = (int) config('distribution.klaster.min_cluster_sample_warning', 30);
        $hasSmallCluster = false;
        $now = now();

        DB::connection('analitik')->transaction(function () use ($run, $result, $snapshotMap, $ruleBasedMap, $minWarning, &$hasSmallCluster, $now) {
            foreach ($result['centroids'] as $c) {
                $isSmall = ((int) $c['member_count']) < $minWarning;
                if ($isSmall) {
                    $hasSmallCluster = true;
                }
                KlasterCentroid::create([
                    'run_ulid' => $run->ulid,
                    'klaster_no' => $c['klaster_no'],
                    'member_count' => $c['member_count'],
                    'small_cluster_warning' => $isSmall,
                    'centroid_json' => $c['centroid'],
                ]);
            }

            $hasilRows = [];
            foreach ($result['assignments'] as $a) {
                $id = $a['id'];
                $hasilRows[] = [
                    'run_ulid' => $run->ulid,
                    'entitas_id' => $id,
                    'klaster_no' => $a['klaster_no'],
                    'jarak_ke_centroid' => $a['jarak_ke_centroid'],
                    'pca_x' => $a['pca_x'],
                    'pca_y' => $a['pca_y'],
                    'rule_based_prioritas' => $ruleBasedMap[$id] ?? null,
                    'fitur_snapshot_json' => json_encode($snapshotMap[$id] ?? [], JSON_THROW_ON_ERROR),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($hasilRows, 500) as $chunk) {
                DB::connection('analitik')->table('klaster_hasil')->insert($chunk);
            }

            $run->update([
                'engine' => $result['engine'],
                'k' => $result['k'],
                'elbow_inertia_json' => $result['elbow'] ?? [],
                'silhouette' => $result['silhouette'],
                'inertia' => $result['inertia'],
                'small_sample_warning' => $hasSmallCluster,
                'status' => 'completed',
                'finished_at' => $now,
            ]);
        });
    }

    private function ruleBasedSarprasPriority(FiturKlasterSarpras $row): string
    {
        if ($row->skor_kondisi_terakhir <= 2 || $row->jumlah_rusak_12bln >= 2) {
            return 'Prioritas Tinggi';
        }
        if ($row->skor_kondisi_terakhir <= 3 || $row->umur_aset >= 6 || $row->tingkat_utilisasi >= 0.75) {
            return 'Prioritas Sedang';
        }

        return 'Prioritas Rendah';
    }

    private function cacheLatestSummary(string $domain, ?KlasterRun $run): void
    {
        if (! $run) {
            return;
        }
        Cache::forever("klaster:latest_summary:{$domain}", [
            'ulid' => $run->ulid,
            'k' => $run->k,
            'silhouette' => $run->silhouette,
            'sample_count' => $run->sample_count,
            'engine' => $run->engine,
            'data_as_of' => $run->data_as_of?->toDateTimeString(),
            'centroids' => $run->centroids->toArray(),
            'labels' => $run->labels->toArray(),
        ]);
    }
}
