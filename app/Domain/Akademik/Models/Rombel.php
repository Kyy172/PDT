<?php

namespace App\Domain\Akademik\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Rombel extends Model
{
    use HasUlids, SoftDeletes;

    protected $connection = 'akademik';

    protected $table = 'rombel';

    protected $fillable = [
        'ulid',
        'tahun_ajaran_ulid',
        'kelas_ref_ulid',
        'kompetensi_keahlian_ulid',
        'wali_guru_ulid',
        'nama',
        'tingkat',
    ];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return ['tingkat' => 'integer'];
    }

    public function keanggotaan(): HasMany
    {
        return $this->hasMany(KeanggotaanRombel::class, 'rombel_ulid', 'ulid');
    }
}
