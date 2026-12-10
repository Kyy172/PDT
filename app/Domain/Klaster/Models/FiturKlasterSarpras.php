<?php

namespace App\Domain\Klaster\Models;

use Illuminate\Database\Eloquent\Model;

class FiturKlasterSarpras extends Model
{
    protected $connection = 'analitik';

    protected $table = 'fitur_klaster_sarpras';

    protected $fillable = [
        'aset_ulid',
        'kode_aset',
        'nama_aset',
        'ruang_nama',
        'umur_aset',
        'skor_kondisi_terakhir',
        'jumlah_rusak_12bln',
        'total_biaya_pemeliharaan',
        'tingkat_utilisasi',
        'kategori_encoded',
        'is_alat_praktik',
        'data_as_of',
    ];

    protected function casts(): array
    {
        return [
            'umur_aset' => 'float',
            'skor_kondisi_terakhir' => 'float',
            'jumlah_rusak_12bln' => 'integer',
            'total_biaya_pemeliharaan' => 'float',
            'tingkat_utilisasi' => 'float',
            'kategori_encoded' => 'integer',
            'is_alat_praktik' => 'boolean',
            'data_as_of' => 'datetime',
        ];
    }
}
