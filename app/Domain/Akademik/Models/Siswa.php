<?php

namespace App\Domain\Akademik\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Siswa extends Model
{
    use HasUlids, SoftDeletes;

    protected $connection = 'akademik';

    protected $table = 'siswa';

    protected $fillable = [
        'ulid',
        'nis',
        'nisn',
        'nama',
        'jk',
        'tgl_lahir',
        'kompetensi_keahlian_ulid',
        'alamat_encrypted',
        'kontak_ortu_encrypted',
        'nik_encrypted',
        'status',
    ];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return [
            'tgl_lahir' => 'date',
            'alamat_encrypted' => 'encrypted',
            'kontak_ortu_encrypted' => 'encrypted',
            'nik_encrypted' => 'encrypted',
        ];
    }

    public function nilai(): HasMany
    {
        return $this->hasMany(Nilai::class, 'siswa_ulid', 'ulid');
    }

    public function presensi(): HasMany
    {
        return $this->hasMany(Presensi::class, 'siswa_ulid', 'ulid');
    }
}
