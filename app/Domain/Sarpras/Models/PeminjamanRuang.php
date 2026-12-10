<?php

namespace App\Domain\Sarpras\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class PeminjamanRuang extends Model
{
    use HasUlids;

    protected $connection = 'sarpras';

    protected $table = 'peminjaman_ruang';

    protected $fillable = [
        'ulid',
        'ruang_ulid',
        'semester_ulid',
        'peminjam_nama',
        'peminjam_user_id',
        'keperluan',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'status',
        'bentrok_jadwal_checked',
        'catatan_saga',
    ];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'bentrok_jadwal_checked' => 'boolean',
        ];
    }
}
