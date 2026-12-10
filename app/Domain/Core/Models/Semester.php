<?php

namespace App\Domain\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Semester extends Model
{
    use HasUlids, SoftDeletes;

    protected $connection = 'core';

    protected $table = 'semester';

    protected $fillable = ['ulid', 'tahun_ajaran_ulid', 'kode', 'nama', 'tipe', 'tanggal_mulai', 'tanggal_selesai', 'is_aktif'];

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
