<?php

namespace App\Domain\Sarpras\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Pemeliharaan extends Model
{
    use HasUlids;

    protected $connection = 'sarpras';

    protected $table = 'pemeliharaan';

    protected $fillable = ['ulid', 'aset_ulid', 'tanggal', 'jenis', 'deskripsi', 'biaya', 'teknisi', 'status'];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'biaya' => 'float',
        ];
    }
}
