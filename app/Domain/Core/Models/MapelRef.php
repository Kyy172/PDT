<?php

namespace App\Domain\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MapelRef extends Model
{
    use HasUlids, SoftDeletes;

    protected $connection = 'core';

    protected $table = 'mapel_ref';

    protected $fillable = ['ulid', 'kode', 'nama', 'kelompok', 'kkm', 'kompetensi_keahlian_ulid', 'is_active'];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return [
            'kkm' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
