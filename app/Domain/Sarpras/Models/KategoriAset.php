<?php

namespace App\Domain\Sarpras\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class KategoriAset extends Model
{
    use HasUlids, SoftDeletes;

    protected $connection = 'sarpras';

    protected $table = 'kategori_aset';

    protected $fillable = ['ulid', 'kode', 'nama', 'umur_ekonomis_tahun'];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return ['umur_ekonomis_tahun' => 'integer'];
    }

    public function aset(): HasMany
    {
        return $this->hasMany(Aset::class, 'kategori_ulid', 'ulid');
    }
}
