<?php

namespace Tests;

use App\Domain\Distribusi\NodeHealth;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    protected static bool $migratedTestNodes = false;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        if (! static::$migratedTestNodes) {
            Artisan::call('distribusi:migrate', ['--fresh' => true]);
            static::$migratedTestNodes = true;
        }
    }

    protected function resetAllTestNodes(): void
    {
        $tables = [
            'core' => ['permission_role', 'role_user', 'permissions', 'roles', 'audit_log', 'pdp_consent_log', 'backup_uji_log', 'outbox_event', 'mapel_ref', 'kelas_ref', 'semester', 'tahun_ajaran', 'kompetensi_keahlian', 'users'],
            'akademik' => ['inbox_event', 'outbox_event', 'ruang_ref', 'mapel_ref_replika', 'kelas_ref_replika', 'semester_replika', 'tahun_ajaran_replika', 'kompetensi_replika', 'uji_kompetensi', 'pkl_penempatan', 'jadwal', 'presensi', 'nilai', 'keanggotaan_rombel', 'rombel', 'guru', 'siswa'],
            'sarpras' => ['inbox_event', 'outbox_event', 'kompetensi_replika', 'peminjaman_ruang', 'pemeliharaan', 'kondisi_aset', 'aset', 'kategori_aset', 'ruang'],
            'analitik' => ['klaster_label', 'klaster_hasil', 'klaster_centroid', 'klaster_run', 'fitur_klaster_sarpras', 'fitur_klaster_siswa', 'etl_sync_log'],
        ];

        foreach ($tables as $conn => $list) {
            foreach ($list as $tbl) {
                DB::connection($conn)->table($tbl)->delete();
            }
        }

        app(NodeHealth::class)->setSimulatedDown('core', false);
        app(NodeHealth::class)->setSimulatedDown('akademik', false);
        app(NodeHealth::class)->setSimulatedDown('sarpras', false);
        app(NodeHealth::class)->setSimulatedDown('analitik', false);
    }
}
