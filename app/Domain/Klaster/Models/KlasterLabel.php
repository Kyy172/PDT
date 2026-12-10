<?php

namespace App\Domain\Klaster\Models;

use Illuminate\Database\Eloquent\Model;

class KlasterLabel extends Model
{
    protected $connection = 'analitik';

    protected $table = 'klaster_label';

    protected $fillable = [
        'run_ulid',
        'klaster_no',
        'label',
        'deskripsi',
        'rekomendasi_tindakan',
        'ditetapkan_oleh',
        'ditetapkan_at',
    ];

    protected function casts(): array
    {
        return [
            'klaster_no' => 'integer',
            'ditetapkan_at' => 'datetime',
        ];
    }
}
