<?php

namespace App\Domain\Akademik\Models;

use Illuminate\Database\Eloquent\Model;

class KeanggotaanRombel extends Model
{
    protected $connection = 'akademik';

    protected $table = 'keanggotaan_rombel';

    protected $fillable = ['rombel_ulid', 'siswa_ulid', 'tahun_ajaran_ulid', 'status'];
}
