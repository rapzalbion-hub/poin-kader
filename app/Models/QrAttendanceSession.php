<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QrAttendanceSession extends Model
{
    /** Hanya diisi oleh QRCodeService di sisi server. */
    protected $fillable = [
        'activity_id',
        'token_hash',
        'token_encrypted',
        'manual_code_hash',
        'manual_code_encrypted',
        'opens_at',
        'expires_at',
        'closed_at',
        'created_by',
    ];

    /** Token tidak boleh ikut ter-serialisasi (JSON/array). */
    protected $hidden = [
        'token_hash',
        'token_encrypted',
        'manual_code_hash',
        'manual_code_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'token_encrypted' => 'encrypted',
            'manual_code_encrypted' => 'encrypted',
            'opens_at' => 'datetime',
            'expires_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'qr_session_id');
    }

    /** Sesi dianggap terbuka jika belum ditutup dan sekarang berada dalam rentang waktunya. */
    public function isOpen(): bool
    {
        return $this->closed_at === null
            && now()->between($this->opens_at, $this->expires_at);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('closed_at')
            ->where('opens_at', '<=', now())
            ->where('expires_at', '>', now());
    }
}