<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
        'admin_role',
        'community_type',
        'phone',
        'address',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role_id' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function roleRecord(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(Feedback::class);
    }

    public function getRoleSlugAttribute(): string
    {
        if (! $this->relationLoaded('roleRecord')) {
            $this->load('roleRecord');
        }

        if ($this->roleRecord) {
            return $this->roleRecord->slug;
        }

        return (int) $this->role_id === 1 ? 'admin' : 'user';
    }

    public function isAdmin(): bool
    {
        return $this->role_slug === 'admin';
    }

    public function isBusinessOwner(): bool
    {
        return ! $this->isAdmin() && $this->community_type === 'Business Owner';
    }
}
