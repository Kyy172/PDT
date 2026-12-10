<?php

namespace Tests\Feature;

use App\Domain\Akademik\Models\Guru;
use App\Domain\Akademik\Models\Jadwal;
use App\Domain\Akademik\Models\Rombel;
use App\Domain\Akademik\Services\AkademikService;
use App\Domain\Core\Services\MasterReferensiService;
use App\Domain\Distribusi\InboxConsumer;
use App\Domain\Sarpras\Services\SarprasService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OutboxIdempotencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resetAllTestNodes();
    }

    public function test_outbox_to_inbox_replication_is_idempotent_across_nodes(): void
    {
        /** @var MasterReferensiService $master */
        $master = app(MasterReferensiService::class);
        $consumer = app(InboxConsumer::class);

        $ta = $master->createTahunAjaran([
            'kode' => '2026/2027',
            'nama' => 'TA 2026/2027',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2027-06-19',
            'is_aktif' => true,
        ]);

        // Pastikan replika sudah masuk ke Node 2 Akademik
        $this->assertDatabaseHas('tahun_ajaran_replika', ['ulid' => $ta->ulid, 'is_aktif' => 1], 'akademik');

        $outboxEvent = DB::connection('core')->table('outbox_event')->where('aggregate_id', $ta->ulid)->first();
        $this->assertNotNull($outboxEvent);
        $this->assertEquals('processed', $outboxEvent->status);

        // Simulasikan pengiriman ulang (duplikat) event yang sama ke InboxConsumer
        $wasDuplicate = $consumer->consumeEvent('core', 'akademik', $outboxEvent);
        $this->assertTrue($wasDuplicate);

        // Jumlah baris di inbox_event dan tahun_ajaran_replika harus tetap 1
        $this->assertEquals(1, DB::connection('akademik')->table('inbox_event')->where('event_id', $outboxEvent->event_id)->count());
        $this->assertEquals(1, DB::connection('akademik')->table('tahun_ajaran_replika')->where('ulid', $ta->ulid)->count());
    }

    public function test_deactivating_ruang_in_sarpras_flags_affected_jadwal_in_akademik(): void
    {
        $master = app(MasterReferensiService::class);
        $sarpras = app(SarprasService::class);
        $akademik = app(AkademikService::class);

        $ta = $master->createTahunAjaran(['kode' => '2026', 'nama' => 'TA 2026', 'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2027-06-30', 'is_aktif' => true]);
        $sem = $master->createSemester(['tahun_ajaran_ulid' => $ta->ulid, 'kode' => 'S1', 'nama' => 'Sem 1', 'tipe' => 'Ganjil', 'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2026-12-20', 'is_aktif' => true]);
        $kelas = $master->createKelasRef(['kode' => 'X', 'tingkat' => 10, 'nama' => 'Kelas X', 'is_active' => true]);
        $mapel = $master->createMapelRef(['kode' => 'MTK', 'nama' => 'Matematika', 'kelompok' => 'Umum', 'kkm' => 75, 'is_active' => true]);

        $ruang = $sarpras->createRuang([
            'kode' => 'LAB-01',
            'nama' => 'Lab TJKT 1',
            'jenis' => 'lab',
            'kapasitas' => 32,
            'jam_tersedia_mingguan' => 40,
            'jam_terpakai_mingguan' => 10,
            'status_k3' => 'layak',
            'status' => 'aktif',
        ]);

        $guru = Guru::create(['nip' => '199001', 'nama' => 'Guru Uji', 'jenis_ptk' => 'Guru Produktif', 'status' => 'aktif']);
        $rombel = Rombel::create(['tahun_ajaran_ulid' => $ta->ulid, 'kelas_ref_ulid' => $kelas->ulid, 'nama' => 'X TJKT 1', 'tingkat' => 10]);

        $jadwal = $akademik->createJadwal([
            'rombel_ulid' => $rombel->ulid,
            'semester_ulid' => $sem->ulid,
            'mapel_ref_ulid' => $mapel->ulid,
            'guru_ulid' => $guru->ulid,
            'ruang_ref_ulid' => $ruang->ulid,
            'hari' => 'Senin',
            'jam_mulai' => '07:30:00',
            'jam_selesai' => '09:00:00',
        ]);

        $this->assertFalse($jadwal->perlu_tinjauan);

        // Nonaktifkan ruang di Node 3 -> Outbox -> Node 2 ruang_ref & tandai jadwal perlu_tinjauan
        $sarpras->updateRuang($ruang, ['status' => 'perbaikan', 'status_k3' => 'perlu_perbaikan']);

        $jadwalFresh = Jadwal::where('ulid', $jadwal->ulid)->first();
        $this->assertTrue($jadwalFresh->perlu_tinjauan);
        $this->assertDatabaseHas('ruang_ref', ['ulid' => $ruang->ulid, 'status' => 'perbaikan'], 'akademik');
    }
}
