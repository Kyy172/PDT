<?php

namespace App\Domain\Klaster\Models;

use Illuminate\Database\Eloquent\Model;

class KlasterCentroid extends Model
{
    protected $connection = 'analitik';

    protected $table = 'klaster_centroid';

    protected $fillable = ['run_ulid', 'klaster_no', 'member_count', 'small_cluster_warning', 'centroid_json'];

    protected function casts(): array
    {
        return [
            'klaster_no' => 'integer',
            'member_count' => 'integer',
            'small_cluster_warning' => 'boolean',
            'centroid_json' => 'array',
        ];
    }
}
