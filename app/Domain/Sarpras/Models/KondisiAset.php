<?php

namespace App\Domain\Sarpras\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class KondisiAset extends Model
{
    use HasUlids;

    protected $connection = 'sarpras';

    protected $table = 'kondisi_aset';

    protected $fillable = ['ulid', 'aset_ulid', 'tanggal', 'skor_kondisi', 'catatan', 'dicatat_oleh'];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'skor_kondisi' => 'integer',
        ];
    }
}
