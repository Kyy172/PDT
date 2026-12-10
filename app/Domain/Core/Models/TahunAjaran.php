<?php

namespace App\Domain\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TahunAjaran extends Model
{
    use HasUlids, SoftDeletes;

    protected $connection = 'core';

    protected $table = 'tahun_ajaran';

    protected $fillable = ['ulid', 'kode', 'nama', 'tanggal_mulai', 'tanggal_selesai', 'is_aktif'];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'is_aktif' => 'boolean',
        ];
    }
}
