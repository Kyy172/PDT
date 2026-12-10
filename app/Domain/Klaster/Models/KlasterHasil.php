<?php

namespace App\Domain\Klaster\Models;

use Illuminate\Database\Eloquent\Model;

class KlasterHasil extends Model
{
    protected $connection = 'analitik';

    protected $table = 'klaster_hasil';

    protected $fillable = [
        'run_ulid',
        'entitas_id',
        'klaster_no',
        'jarak_ke_centroid',
        'pca_x',
        'pca_y',
        'rule_based_prioritas',
        'fitur_snapshot_json',
    ];

    protected function casts(): array
    {
        return [
            'klaster_no' => 'integer',
            'jarak_ke_centroid' => 'float',
            'pca_x' => 'float',
            'pca_y' => 'float',
            'fitur_snapshot_json' => 'array',
        ];
    }
}
