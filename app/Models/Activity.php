<?php

namespace App\Models;

use App\Enums\ActivityStatus;
use App\Enums\AttendanceStatus;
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

    /**
     * created_by dan status diatur eksplisit oleh ActivityService,
     * bukan lewat mass assignment dari input form.
     */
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

    /**
     * Kegiatan dianggap sudah punya riwayat (untuk penguncian kolom kategori/tanggal/sasaran
     * dan penghapusan) bila sudah memiliki presensi, transaksi poin, ATAU sesi QR.
     */
    public function hasHistory(): bool
    {
        return $this->attendances()->exists()
            || $this->pointTransactions()->exists()
            || $this->qrSessions()->exists();
    }

    /**
     * Jumlah kursi kuota yang terpakai: presensi berstatus pending + approved
     * (presensi berstatus rejected tidak memakan kursi).
     */
    public function seatsTaken(): int
    {
        return (int) $this->attendances()
            ->whereIn('status', [
                AttendanceStatus::Pending->value,
                AttendanceStatus::Approved->value,
            ])
            ->count();
    }

    /**
     * Kegiatan hanya boleh dihapus jika masih berstatus draft dan belum memiliki riwayat apa pun.
     */
    public function canBeDeleted(): bool
    {
        return $this->status === ActivityStatus::Draft && ! $this->hasHistory();
    }

    /** Kegiatan yang sasarannya mencakup organisasi tertentu (termasuk gabungan). */
    public function scopeForOrganization(Builder $query, Organization $organization): Builder
    {
        return $query->whereIn('target_organization', [
            $organization->value,
            TargetOrganization::Gabungan->value,
        ]);
    }

    /**
     * Kegiatan yang terlihat oleh Anggota:
     * - Hanya status published, ongoing, completed, atau cancelled (draft TIDAK PERNAH terlihat).
     * - Sasaran mencakup organisasi anggota; jika anggota belum punya baris members ($organization === null),
     *   hanya melihat kegiatan bersasaran GABUNGAN.
     */
    public function scopeVisibleToMember(Builder $query, ?Organization $organization): Builder
    {
        $query->whereIn('status', [
            ActivityStatus::Published->value,
            ActivityStatus::Ongoing->value,
            ActivityStatus::Completed->value,
            ActivityStatus::Cancelled->value,
        ]);

        if ($organization !== null) {
            return $query->forOrganization($organization);
        }

        return $query->where('target_organization', TargetOrganization::Gabungan->value);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->whereDate('activity_date', '>=', now()->toDateString())
            ->orderBy('activity_date')
            ->orderBy('start_time');
    }
}
