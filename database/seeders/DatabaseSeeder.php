<?php

namespace Database\Seeders;

use App\Domain\Core\Models\Permission;
use App\Domain\Core\Models\Role;
use App\Domain\Core\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeder minimal: hanya membuat 3 peran RBAC & 3 akun login inti.
     * Seluruh data sekolah (master, siswa, guru, ruang, aset, nilai, klaster)
     * sengaja dikosongkan agar dapat diisi langsung dengan data asli.
     *
     * Lihat panduan lengkap di: docs/PANDUAN_PENGISIAN_DATA.md
     */
    public function run(): void
    {
        $roleDefs = [
            ['slug' => 'admin', 'name' => 'Admin Sistem', 'description' => 'Kelola pengguna, data master sekolah, database & backup, serta riwayat aktivitas'],
            ['slug' => 'waka_sarpras', 'name' => 'Waka Sarpras', 'description' => 'Kelola ruang/bengkel, aset, kondisi, pemeliharaan, peminjaman & prioritas aset'],
            ['slug' => 'guru', 'name' => 'Guru / Wali Kelas', 'description' => 'Kelola data siswa, guru, kelas, jadwal, nilai, kehadiran & profil siswa'],
        ];

        $roleIds = [];
        foreach ($roleDefs as $r) {
            $role = Role::updateOrCreate(['slug' => $r['slug']], $r);
            $roleIds[$r['slug']] = $role->id;
        }

        $permSlugs = [
            ['slug' => 'akademik.manage', 'name' => 'Kelola Data Akademik', 'group' => 'akademik'],
            ['slug' => 'sarpras.manage', 'name' => 'Kelola Data Sarpras', 'group' => 'sarpras'],
            ['slug' => 'klaster.manage', 'name' => 'Jalankan & Labeli Klaster', 'group' => 'analitik'],
            ['slug' => 'distribusi.manage', 'name' => 'Kelola Node, User & Backup', 'group' => 'distribusi'],
        ];
        foreach ($permSlugs as $p) {
            Permission::updateOrCreate(['slug' => $p['slug']], $p);
        }

        $password = Hash::make('password123');
        $userDefs = [
            ['name' => 'Admin Sekolah', 'email' => 'admin@smk.test', 'role_slug' => 'admin'],
            ['name' => 'Waka Sarpras', 'email' => 'sarpras@smk.test', 'role_slug' => 'waka_sarpras'],
            ['name' => 'Guru / Wali Kelas', 'email' => 'guru@smk.test', 'role_slug' => 'guru'],
        ];

        foreach ($userDefs as $ud) {
            $u = User::updateOrCreate(['email' => $ud['email']], [
                'name' => $ud['name'],
                'password' => $password,
                'role_slug' => $ud['role_slug'],
                'is_active' => true,
            ]);
            $u->roles()->sync([$roleIds[$ud['role_slug']]]);
        }
    }
}
