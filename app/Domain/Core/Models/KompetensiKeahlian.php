<?php

namespace App\Domain\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class KompetensiKeahlian extends Model
{
    use HasUlids, SoftDeletes;

    protected $connection = 'core';

    protected $table = 'kompetensi_keahlian';

    protected $fillable = ['ulid', 'kode', 'nama', 'bidang_keahlian', 'is_active'];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
