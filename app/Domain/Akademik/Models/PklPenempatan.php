<?php

namespace App\Domain\Akademik\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PklPenempatan extends Model
{
    use HasUlids, SoftDeletes;

    protected $connection = 'akademik';

    protected $table = 'pkl_penempatan';

    protected $fillable = [
        'ulid',
        'siswa_ulid',
        'semester_ulid',
        'kompetensi_keahlian_ulid',
        'nama_dudi',
        'lokasi_dudi',
        'pembimbing_guru_ulid',
        'tanggal_mulai',
        'tanggal_selesai',
        'nilai_industri',
        'status',
    ];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'nilai_industri' => 'float',
        ];
    }
}
