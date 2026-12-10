<?php

namespace App\Domain\Akademik\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Nilai extends Model
{
    use HasUlids;

    protected $connection = 'akademik';

    protected $table = 'nilai';

    protected $fillable = [
        'ulid',
        'siswa_ulid',
        'mapel_ref_ulid',
        'semester_ulid',
        'tahun_ajaran_ulid',
        'jenis',
        'skor',
        'kkm',
        'catatan',
    ];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return [
            'skor' => 'float',
            'kkm' => 'integer',
        ];
    }
}
