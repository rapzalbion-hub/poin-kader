<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use HasFactory, SoftDeletes;

    /** user_id diatur lewat relasi (User::member()), bukan mass assignment. */
    protected $fillable = [
        'nia',
        'gender',
        'organization',
        'position',
        'address',
        'join_date',
        'photo_path',
    ];

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'organization' => Organization::class,
            'join_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class);
    }

    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'member_badges')
            ->withPivot(['awarded_by', 'awarded_at', 'notes'])
            ->withTimestamps();
    }

    /** Total poin seumur hidup (jumlah seluruh transaksi di ledger). */
    public function totalPoints(): int
    {
        return (int) $this->pointTransactions()->sum('points');
    }

    public function scopeOfOrganization(Builder $query, Organization $organization): Builder
    {
        return $query->where('organization', $organization->value);
    }
}