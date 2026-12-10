<?php

namespace Tests\Feature;

use App\Domain\Akademik\Models\Siswa;
use App\Domain\Core\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RbacAndPrivacyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->resetAllTestNodes();
    }

    public function test_three_core_roles_enforce_domain_boundaries(): void
    {
        $admin = User::create([
            'name' => 'Admin Uji',
            'email' => 'admin.uji@smk.test',
            'password' => Hash::make('password123'),
            'role_slug' => 'admin',
            'is_active' => true,
        ]);

        $sarpras = User::create([
            'name' => 'Waka Sarpras Uji',
            'email' => 'sarpras.uji@smk.test',
            'password' => Hash::make('password123'),
            'role_slug' => 'waka_sarpras',
            'is_active' => true,
        ]);

        $guru = User::create([
            'name' => 'Guru Uji',
            'email' => 'guru.uji@smk.test',
            'password' => Hash::make('password123'),
            'role_slug' => 'guru',
            'is_active' => true,
        ]);

        // Admin dapat mengakses Peta Distribusi, Manajemen User, dan Audit
        $this->actingAs($admin)->get(route('distribusi.peta'))->assertOk();
        $this->actingAs($admin)->get(route('core.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('core.audit.index'))->assertOk();

        // Waka Sarpras boleh akses modul sarpras, tapi ditolak di user admin & mutasi siswa
        $this->actingAs($sarpras)->get(route('sarpras.ruang.index'))->assertOk();
        $this->actingAs($sarpras)->get(route('core.users.index'))->assertForbidden();
        $this->actingAs($sarpras)->post(route('akademik.siswa.store'), [])->assertForbidden();

        // Guru boleh akses akademik & klaster, tapi ditolak di admin distribusi/user & mutasi ruang sarpras
        $this->actingAs($guru)->get(route('akademik.siswa.index'))->assertOk();
        $this->actingAs($guru)->get(route('akademik.nilai_presensi.index'))->assertOk();
        $this->actingAs($guru)->get(route('core.users.index'))->assertForbidden();
        $this->actingAs($guru)->post(route('sarpras.ruang.store'), [])->assertForbidden();
    }

    public function test_student_sensitive_fields_are_encrypted_at_rest_and_masked_in_list(): void
    {
        $guru = User::create([
            'name' => 'Guru Wali',
            'email' => 'guru.wali@smk.test',
            'password' => Hash::make('password123'),
            'role_slug' => 'guru',
            'is_active' => true,
        ]);

        $siswa = Siswa::create([
            'nis' => '2026999',
            'nama' => 'Siswa Terlindungi',
            'jk' => 'L',
            'tgl_lahir' => '2009-05-10',
            'nik_encrypted' => '3275011005090007',
            'kontak_ortu_encrypted' => '081298765432',
            'alamat_encrypted' => 'Jl. Merdeka Selatan No. 99',
            'status' => 'aktif',
        ]);

        // Pastikan di DB mentah tersimpan terenkripsi (bukan plaintext)
        $raw = DB::connection('akademik')->table('siswa')->where('ulid', $siswa->ulid)->first();
        $this->assertNotEquals('3275011005090007', $raw->nik_encrypted);

        // Di halaman daftar siswa, NIK mentah tidak boleh tampil sebelum klik Buka PDP
        $this->actingAs($guru)->get(route('akademik.siswa.index'))
            ->assertOk()
            ->assertDontSee('3275011005090007');
    }
}
