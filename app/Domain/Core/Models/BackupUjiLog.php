<?php

namespace App\Domain\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class BackupUjiLog extends Model
{
    use HasUlids;

    protected $connection = 'core';

    protected $table = 'backup_uji_log';

    protected $fillable = [
        'ulid',
        'node',
        'jenis_aksi',
        'file_path',
        'ukuran_bytes',
        'durasi_detik',
        'status',
        'catatan',
        'dilakukan_oleh',
        'executed_at',
    ];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return [
            'ukuran_bytes' => 'integer',
            'durasi_detik' => 'float',
            'executed_at' => 'datetime',
        ];
    }
}
