<?php

namespace App\Domain\Akademik\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UjiKompetensi extends Model
{
    use HasUlids, SoftDeletes;

    protected $connection = 'akademik';

    protected $table = 'uji_kompetensi';

    protected $fillable = [
        'ulid',
        'siswa_ulid',
        'semester_ulid',
        'kompetensi_keahlian_ulid',
        'skema_sertifikasi',
        'asesor',
        'tanggal_uji',
        'skor',
        'predikat',
    ];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return [
            'tanggal_uji' => 'date',
            'skor' => 'float',
        ];
    }
}
