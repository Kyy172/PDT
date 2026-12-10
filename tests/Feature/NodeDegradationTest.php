<?php

namespace Tests\Feature;

use App\Domain\Core\Models\User;
use App\Domain\Core\Services\MasterReferensiService;
use App\Domain\Distribusi\InboxConsumer;
use App\Domain\Distribusi\NodeHealth;
use App\Domain\Klaster\Services\KlasterService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class NodeDegradationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resetAllTestNodes();
    }

    public function test_akademik_stays_operational_and_outbox_queues_when_sarpras_is_down(): void
    {
        $user = User::create([
            'name' => 'Admin Uji',
            'email' => 'admin.uji@smk.test',
            'password' => Hash::make('password123'),
            'role_slug' => 'admin',
            'is_active' => true,
        ]);

        /** @var NodeHealth $health */
        $health = app(NodeHealth::class);
        $health->setSimulatedDown('sarpras', true);

        // Modul Akademik tetap berjalan normal (200 OK)
        $this->actingAs($user)->get(route('akademik.siswa.index'))->assertOk();

        // Modul Sarpras menampilkan halaman degradasi terkendali
        $this->actingAs($user)->get(route('sarpras.ruang.index'))
            ->assertOk()
            ->assertSee('Degradasi Layanan Terkendali');

        // Perubahan kompetensi di Core menulis outbox ke akademik & sarpras; target sarpras harus tertunda (pending)
        $master = app(MasterReferensiService::class);
        $komp = $master->createKompetensi(['kode' => 'RPL', 'nama' => 'RPL', 'is_active' => true]);

        $this->assertDatabaseHas('outbox_event', [
            'aggregate_id' => $komp->ulid,
            'target_node' => 'akademik',
            'status' => 'processed',
        ], 'core');

        $this->assertDatabaseHas('outbox_event', [
            'aggregate_id' => $komp->ulid,
            'target_node' => 'sarpras',
            'status' => 'pending',
        ], 'core');

        // Pulihkan Node 3 Sarpras & jalankan InboxConsumer -> event tertunda terkirim tanpa duplikasi
        $health->setSimulatedDown('sarpras', false);
        $syncRes = app(InboxConsumer::class)->dispatchPending('core');

        $this->assertEquals(1, $syncRes['processed']);
        $this->assertDatabaseHas('kompetensi_replika', ['ulid' => $komp->ulid], 'sarpras');
        $this->assertEquals(1, DB::connection('sarpras')->table('kompetensi_replika')->where('ulid', $komp->ulid)->count());
    }

    public function test_klasterisasi_siswa_rejects_cleanly_when_akademik_is_down(): void
    {
        $health = app(NodeHealth::class);
        $health->setSimulatedDown('akademik', true);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Node 2 (Akademik) sedang offline');

        app(KlasterService::class)->runSiswaClustering('01JFAKE000000000000000000', 3, false, true);
    }
}
