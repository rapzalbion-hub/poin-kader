<?php

namespace App\Models;

use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Enums\ParticipationRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Attendance extends Model
{
    use HasFactory;

    /**
     * Field verifikasi (status, verified_by, verified_at, rejection_reason)
     * sengaja TIDAK fillable: hanya diubah oleh AttendanceService.
     */
    protected $fillable = [
        'activity_id',
        'member_id',
        'qr_session_id',
        'participation_role',
        'method',
        'scanned_at',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'status' => AttendanceStatus::class,
            'participation_role' => ParticipationRole::class,
            'method' => AttendanceMethod::class,
            'scanned_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function qrSession(): BelongsTo
    {
        return $this->belongsTo(QrAttendanceSession::class, 'qr_session_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class);
    }

    public function earnTransaction(): HasOne
    {
        return $this->hasOne(PointTransaction::class)->where('type', 'EARN');
    }

    public function isPending(): bool
    {
        return $this->status === AttendanceStatus::Pending;
    }

    public function isApproved(): bool
    {
        return $this->status === AttendanceStatus::Approved;
    }

    public function isRejected(): bool
    {
        return $this->status === AttendanceStatus::Rejected;
    }
}