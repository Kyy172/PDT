<?php

namespace App\Domain\Akademik\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Presensi extends Model
{
    use HasUlids;

    protected $connection = 'akademik';

    protected $table = 'presensi';

    protected $fillable = [
        'ulid',
        'siswa_ulid',
        'semester_ulid',
        'tahun_ajaran_ulid',
        'tanggal',
        'status',
        'keterangan',
    ];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }
}
