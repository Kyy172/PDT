<?php

namespace App\Domain\Akademik\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Guru extends Model
{
    use HasUlids, SoftDeletes;

    protected $connection = 'akademik';

    protected $table = 'guru';

    protected $fillable = [
        'ulid',
        'nip',
        'nama',
        'jenis_ptk',
        'kompetensi_keahlian_ulid',
        'status',
    ];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }
}
