<?php

namespace App\Domain\Klaster\Models;

use Illuminate\Database\Eloquent\Model;

class EtlSyncLog extends Model
{
    protected $connection = 'analitik';

    protected $table = 'etl_sync_log';

    protected $fillable = ['domain', 'records_processed', 'data_as_of', 'duration_ms', 'status', 'notes'];

    protected function casts(): array
    {
        return [
            'records_processed' => 'integer',
            'data_as_of' => 'datetime',
            'duration_ms' => 'float',
        ];
    }
}
