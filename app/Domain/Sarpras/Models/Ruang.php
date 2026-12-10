<?php

namespace App\Domain\Sarpras\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ruang extends Model
{
    use HasUlids, SoftDeletes;

    protected $connection = 'sarpras';

    protected $table = 'ruang';

    protected $fillable = [
        'ulid',
        'kode',
        'nama',
        'jenis',
        'kompetensi_keahlian_ulid',
        'kapasitas',
        'jam_tersedia_mingguan',
        'jam_terpakai_mingguan',
        'status_k3',
        'status',
    ];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return [
            'kapasitas' => 'integer',
            'jam_tersedia_mingguan' => 'float',
            'jam_terpakai_mingguan' => 'float',
        ];
    }

    public function aset(): HasMany
    {
        return $this->hasMany(Aset::class, 'ruang_ulid', 'ulid');
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(PeminjamanRuang::class, 'ruang_ulid', 'ulid');
    }
}
