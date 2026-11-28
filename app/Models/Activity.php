<?php

namespace App\Models;

use App\Enums\ActivityStatus;
use App\Enums\Organization;
use App\Enums\TargetOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Activity extends Model
{
    use HasFactory, SoftDeletes;

    /** created_by diatur oleh service/controller, bukan dari input form. */
    protected $fillable = [
        'title',
        'activity_category_id',
        'description',
        'poster_path',
        'activity_date',
        'start_time',
        'end_time',
        'location',
        'organizer',
        'target_organization',
        'quota',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'target_organization' => TargetOrganization::class,
            'status' => ActivityStatus::class,
            'quota' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ActivityCategory::class, 'activity_category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function qrSessions(): HasMany
    {
        return $this->hasMany(QrAttendanceSession::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class);
    }

    /** Kegiatan yang sudah punya presensi atau poin tidak boleh dihapus sembarangan. */
    public function hasHistory(): bool
    {
        return $this->attendances()->exists() || $this->pointTransactions()->exists();
    }

    /** Kegiatan yang sasarannya mencakup organisasi tertentu (termasuk gabungan). */
    public function scopeForOrganization(Builder $query, Organization $organization): Builder
    {
        return $query->whereIn('target_organization', [
            $organization->value,
            TargetOrganization::Gabungan->value,
        ]);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->whereDate('activity_date', '>=', now()->toDateString())
            ->orderBy('activity_date')
            ->orderBy('start_time');
    }
}