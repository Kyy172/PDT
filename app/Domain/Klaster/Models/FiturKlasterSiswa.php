<?php

namespace App\Domain\Klaster\Models;

use Illuminate\Database\Eloquent\Model;

class FiturKlasterSiswa extends Model
{
    protected $connection = 'analitik';

    protected $table = 'fitur_klaster_siswa';

    protected $fillable = [
        'pseudonim_id',
        'semester_ulid',
        'kompetensi_kode',
        'rata_nilai',
        'std_dev_nilai',
        'tren_nilai',
        'persen_hadir',
        'jumlah_alpa',
        'mapel_bawah_kkm',
        'nilai_praktik_rata',
        'data_as_of',
    ];

    protected function casts(): array
    {
        return [
            'rata_nilai' => 'float',
            'std_dev_nilai' => 'float',
            'tren_nilai' => 'float',
            'persen_hadir' => 'float',
            'jumlah_alpa' => 'integer',
            'mapel_bawah_kkm' => 'integer',
            'nilai_praktik_rata' => 'float',
            'data_as_of' => 'datetime',
        ];
    }
}
