<?php

namespace App\Domain\Core\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $connection = 'core';

    protected $table = 'audit_log';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'user_name',
        'role_slug',
        'action',
        'node',
        'entity_type',
        'entity_id',
        'summary',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
