<?php

namespace App\Domain\Akademik\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Jadwal extends Model
{
    use HasUlids, SoftDeletes;

    protected $connection = 'akademik';

    protected $table = 'jadwal';

    protected $attributes = [
        'perlu_tinjauan' => false,
    ];

    protected $fillable = [
        'ulid',
        'rombel_ulid',
        'semester_ulid',
        'mapel_ref_ulid',
        'guru_ulid',
        'ruang_ref_ulid',
        'hari',
        'jam_mulai',
        'jam_selesai',
        'perlu_tinjauan',
        'catatan_tinjauan',
    ];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return ['perlu_tinjauan' => 'boolean'];
    }
}
