<?php

namespace App\Domain\Sarpras\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Aset extends Model
{
    use HasUlids, SoftDeletes;

    protected $connection = 'sarpras';

    protected $table = 'aset';

    protected $fillable = [
        'ulid',
        'kode',
        'nama',
        'kategori_ulid',
        'ruang_ulid',
        'kompetensi_keahlian_ulid',
        'is_alat_praktik',
        'tahun_perolehan',
        'nilai_perolehan',
        'status_k3',
        'tanggal_kalibrasi_terakhir',
        'status',
    ];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return [
            'is_alat_praktik' => 'boolean',
            'tahun_perolehan' => 'integer',
            'nilai_perolehan' => 'float',
            'tanggal_kalibrasi_terakhir' => 'date',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriAset::class, 'kategori_ulid', 'ulid');
    }

    public function ruang(): BelongsTo
    {
        return $this->belongsTo(Ruang::class, 'ruang_ulid', 'ulid');
    }

    public function kondisiRiwayat(): HasMany
    {
        return $this->hasMany(KondisiAset::class, 'aset_ulid', 'ulid');
    }

    public function pemeliharaan(): HasMany
    {
        return $this->hasMany(Pemeliharaan::class, 'aset_ulid', 'ulid');
    }
}
