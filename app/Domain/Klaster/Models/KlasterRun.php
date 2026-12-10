<?php

namespace App\Domain\Klaster\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KlasterRun extends Model
{
    use HasUlids;

    protected $connection = 'analitik';

    protected $table = 'klaster_run';

    protected $fillable = [
        'ulid',
        'domain',
        'semester_ulid',
        'algoritma',
        'engine',
        'k',
        'auto_k',
        'elbow_inertia_json',
        'silhouette',
        'inertia',
        'sample_count',
        'small_sample_warning',
        'rule_based_summary_json',
        'parameter_json',
        'status',
        'error_message',
        'data_as_of',
        'started_at',
        'finished_at',
    ];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return [
            'k' => 'integer',
            'auto_k' => 'boolean',
            'elbow_inertia_json' => 'array',
            'silhouette' => 'float',
            'inertia' => 'float',
            'sample_count' => 'integer',
            'small_sample_warning' => 'boolean',
            'rule_based_summary_json' => 'array',
            'parameter_json' => 'array',
            'data_as_of' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function centroids(): HasMany
    {
        return $this->hasMany(KlasterCentroid::class, 'run_ulid', 'ulid');
    }

    public function hasil(): HasMany
    {
        return $this->hasMany(KlasterHasil::class, 'run_ulid', 'ulid');
    }

    public function labels(): HasMany
    {
        return $this->hasMany(KlasterLabel::class, 'run_ulid', 'ulid');
    }
}
