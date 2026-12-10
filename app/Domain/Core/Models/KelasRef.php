<?php

namespace App\Domain\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class KelasRef extends Model
{
    use HasUlids, SoftDeletes;

    protected $connection = 'core';

    protected $table = 'kelas_ref';

    protected $fillable = ['ulid', 'kode', 'tingkat', 'nama', 'is_active'];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return [
            'tingkat' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
