<?php

namespace Tests\Feature;

use App\Domain\Core\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmptyDatabaseSmokeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resetAllTestNodes();
    }

    public function test_all_pages_render_cleanly_when_database_is_empty(): void
    {
        $admin = User::create([
            'name' => 'Admin Kosong',
            'email' => 'admin.empty@smk.test',
            'password' => Hash::make('password123'),
            'role_slug' => 'admin',
            'is_active' => true,
        ]);

        $routes = [
            route('dashboard'),
            route('akademik.siswa.index'),
            route('akademik.jadwal.index'),
            route('akademik.nilai_presensi.index'),
            route('sarpras.ruang.index'),
            route('sarpras.aset.index'),
            route('sarpras.peminjaman.index'),
            route('klaster.index', ['domain' => 'siswa']),
            route('klaster.index', ['domain' => 'sarpras']),
            route('distribusi.peta'),
            route('core.master.index'),
            route('core.users.index'),
            route('core.audit.index'),
        ];

        foreach ($routes as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }
}
