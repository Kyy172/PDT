<?php

namespace Tests\Feature;

use App\Domain\Akademik\Models\Guru;
use App\Domain\Akademik\Models\Rombel;
use App\Domain\Akademik\Services\AkademikService;
use App\Domain\Core\Services\MasterReferensiService;
use App\Domain\Distribusi\NodeHealth;
use App\Domain\Distribusi\PeminjamanRuangSaga;
use App\Domain\Sarpras\Services\SarprasService;
use Carbon\Carbon;
use Tests\TestCase;

class PeminjamanRuangSagaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resetAllTestNodes();
    }

    public function test_saga_compensates_when_room_booking_conflicts_with_akademik_jadwal(): void
    {
        $master = app(MasterReferensiService::class);
        $sarpras = app(SarprasService::class);
        $akademik = app(AkademikService::class);
        $saga = app(PeminjamanRuangSaga::class);

        $ta = $master->createTahunAjaran(['kode' => '2026', 'nama' => 'TA 2026', 'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2027-06-30', 'is_aktif' => true]);
        $sem = $master->createSemester(['tahun_ajaran_ulid' => $ta->ulid, 'kode' => 'S1', 'nama' => 'Sem 1', 'tipe' => 'Ganjil', 'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2026-12-20', 'is_aktif' => true]);
        $kelas = $master->createKelasRef(['kode' => 'XI', 'tingkat' => 11, 'nama' => 'Kelas XI', 'is_active' => true]);
        $mapel = $master->createMapelRef(['kode' => 'PBO', 'nama' => 'PBO', 'kelompok' => 'Kejuruan', 'kkm' => 75, 'is_active' => true]);

        $ruang = $sarpras->createRuang([
            'kode' => 'BKL-01',
            'nama' => 'Bengkel PPLG',
            'jenis' => 'bengkel',
            'kapasitas' => 30,
            'jam_tersedia_mingguan' => 40,
            'jam_terpakai_mingguan' => 10,
            'status_k3' => 'layak',
            'status' => 'aktif',
        ]);

        $guru = Guru::create(['nip' => '199102', 'nama' => 'Guru PPLG', 'jenis_ptk' => 'Guru Produktif', 'status' => 'aktif']);
        $rombel = Rombel::create(['tahun_ajaran_ulid' => $ta->ulid, 'kelas_ref_ulid' => $kelas->ulid, 'nama' => 'XI PPLG 1', 'tingkat' => 11]);

        $akademik->createJadwal([
            'rombel_ulid' => $rombel->ulid,
            'semester_ulid' => $sem->ulid,
            'mapel_ref_ulid' => $mapel->ulid,
            'guru_ulid' => $guru->ulid,
            'ruang_ref_ulid' => $ruang->ulid,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
        ]);

        $nextMonday = Carbon::parse('next monday')->toDateString();

        // Peminjaman bentrok (08:30 - 09:30 Senin) -> harus dikompensasi (ditolak)
        $bentrok = $saga->ajukanDanValidasi([
            'ruang_ulid' => $ruang->ulid,
            'semester_ulid' => $sem->ulid,
            'peminjam_nama' => 'Panitia Lomba',
            'keperluan' => 'Latihan LKS',
            'tanggal' => $nextMonday,
            'jam_mulai' => '08:30:00',
            'jam_selesai' => '09:30:00',
        ]);
        $this->assertEquals('ditolak', $bentrok->status);
        $this->assertTrue($bentrok->bentrok_jadwal_checked);

        // Peminjaman tidak bentrok (13:00 - 15:00 Senin) -> disetujui
        $aman = $saga->ajukanDanValidasi([
            'ruang_ulid' => $ruang->ulid,
            'semester_ulid' => $sem->ulid,
            'peminjam_nama' => 'Ekskul Coding',
            'keperluan' => 'Workshop',
            'tanggal' => $nextMonday,
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '15:00:00',
        ]);
        $this->assertEquals('disetujui', $aman->status);

        // Jika Node Akademik offline -> degradasi ke status 'diajukan'
        app(NodeHealth::class)->setSimulatedDown('akademik', true);
        $degraded = $saga->ajukanDanValidasi([
            'ruang_ulid' => $ruang->ulid,
            'semester_ulid' => $sem->ulid,
            'peminjam_nama' => 'OSIS',
            'keperluan' => 'Rapat',
            'tanggal' => $nextMonday,
            'jam_mulai' => '15:30:00',
            'jam_selesai' => '17:00:00',
        ]);
        $this->assertEquals('diajukan', $degraded->status);
        $this->assertFalse($degraded->bentrok_jadwal_checked);
    }
}
