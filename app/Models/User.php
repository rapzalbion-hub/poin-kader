<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Sengaja TANPA role dan is_active: keduanya hanya boleh diatur
     * secara eksplisit oleh service, bukan lewat mass assignment.
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'phone',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'password' => 'hashed',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    protected function username(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => strtolower(trim($value)),
        );
    }

    protected function email(): Attribute
    {
        return Attribute::make(
            set: function (?string $value) {
                $value = $value === null ? '' : strtolower(trim($value));

                return $value === '' ? null : $value;
            },
        );
    }

    public function member(): HasOne
    {
        return $this->hasOne(Member::class);
    }

    public function hasRole(UserRole $role): bool
    {
        return $this->role === $role;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isPengurus(): bool
    {
        return $this->role === UserRole::Pengurus;
    }

    public function isAnggota(): bool
    {
        return $this->role === UserRole::Anggota;
    }

    /** Admin Utama atau Pengurus. */
    public function isStaff(): bool
    {
        return $this->role?->isStaff() ?? false;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOfRole(Builder $query, UserRole $role): Builder
    {
        return $query->where('role', $role->value);
    }
}