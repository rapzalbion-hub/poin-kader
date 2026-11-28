<?php

namespace App\Models;

use App\Enums\PointTransactionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Ledger poin: append-only. Koreksi dilakukan dengan transaksi baru
 * (REVERSAL / ADJUSTMENT), bukan dengan mengubah atau menghapus baris lama.
 * Perlindungan ganda: guard di model ini + trigger di database.
 */
class PointTransaction extends Model
{
    public const UPDATED_AT = null;

    /** Hanya ditulis oleh PointService. */
    protected $fillable = [
        'member_id',
        'type',
        'points',
        'attendance_id',
        'activity_id',
        'period_id',
        'reverses_transaction_id',
        'description',
        'reason',
        'created_by',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => PointTransactionType::class,
            'points' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Isi waktu dari aplikasi (Asia/Jakarta), bukan default database (UTC).
        static::creating(function (self $transaction): void {
            $transaction->occurred_at ??= now();
        });

        static::updating(function (): void {
            throw new LogicException('Transaksi poin tidak dapat diubah. Buat transaksi koreksi baru.');
        });

        static::deleting(function (): void {
            throw new LogicException('Transaksi poin tidak dapat dihapus. Buat transaksi koreksi baru.');
        });
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Transaksi yang dikoreksi oleh transaksi ini (jika jenisnya REVERSAL). */
    public function reversedTransaction(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reverses_transaction_id');
    }

    /** Transaksi koreksi yang membatalkan transaksi ini (jika ada). */
    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reverses_transaction_id');
    }

    public function scopeInMonth(Builder $query, int $year, int $month): Builder
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth();

        return $query->whereBetween('occurred_at', [$start, $start->copy()->endOfMonth()]);
    }

    public function scopeInPeriod(Builder $query, Period|int $period): Builder
    {
        return $query->where('period_id', $period instanceof Period ? $period->id : $period);
    }
}