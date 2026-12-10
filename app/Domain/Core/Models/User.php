<?php

namespace App\Domain\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, HasUlids, Notifiable, SoftDeletes;

    protected $connection = 'core';

    protected $table = 'users';

    protected $fillable = [
        'ulid',
        'name',
        'email',
        'password',
        'role_slug',
        'kompetensi_keahlian_ulid',
        'guru_ulid',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user', 'user_id', 'role_id');
    }

    public function hasRole(string|array $roles): bool
    {
        $targets = is_array($roles) ? $roles : [$roles];

        if (in_array($this->role_slug, $targets, true)) {
            return true;
        }

        return $this->roles()->whereIn('slug', $targets)->exists();
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->role_slug === 'admin') {
            return true;
        }

        return Role::query()
            ->where('slug', $this->role_slug)
            ->whereHas('permissions', fn ($q) => $q->where('slug', $permissionSlug))
            ->exists();
    }

    public function roleLabel(): string
    {
        return match ($this->role_slug) {
            'admin' => 'Admin Sistem',
            'waka_sarpras' => 'Waka Sarpras',
            'guru' => 'Guru / Wali Kelas',
            default => ucfirst(str_replace('_', ' ', $this->role_slug)),
        };
    }
}
