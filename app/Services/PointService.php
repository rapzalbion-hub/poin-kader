<?php

namespace App\Services;

use App\Enums\ParticipationRole;
use App\Enums\PointTransactionType;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Period;
use App\Models\PointRule;
use App\Models\PointTransaction;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class PointService
{
    /**
     * Muat seluruh aturan poin aktif sekali saja sebagai peta:
     * [activity_category_id][participation_role_value] => points
     *
     * @return array<int, array<string, int>>
     */
    public function activeRulesMap(): array
    {
        $rules = PointRule::query()
            ->where('is_active', true)
            ->get(['activity_category_id', 'participation_role', 'points']);

        $map = [];
        foreach ($rules as $rule) {
            $roleKey = $rule->participation_role instanceof ParticipationRole
                ? $rule->participation_role->value
                : (string) $rule->participation_role;

            $map[(int) $rule->activity_category_id][$roleKey] = (int) $rule->points;
        }

        return $map;
    }

    /**
     * Ambil nilai poin untuk kombinasi kategori kegiatan dan peran partisipasi.
     * Mengembalikan null jika aturan tidak ditemukan atau tidak aktif.
     */
    public function pointsFor(int $categoryId, ParticipationRole $role): ?int
    {
        $points = PointRule::query()
            ->where('activity_category_id', $categoryId)
            ->where('participation_role', $role->value)
            ->where('is_active', true)
            ->value('points');

        if ($points === null) {
            return null;
        }

        return (int) $points;
    }

    /**
     * Buat transaksi poin EARN saat presensi disetujui.
     * Menolak dengan ValidationException bila aturan poin tidak ada atau points <= 0.
     */
    public function awardForAttendance(
        Attendance $attendance,
        Activity $activity,
        ParticipationRole $role,
        User $verifier,
    ): PointTransaction {
        $points = $this->pointsFor((int) $activity->activity_category_id, $role);

        if ($points === null || $points <= 0) {
            $categoryName = $activity->category?->name ?? 'kategori kegiatan ini';
            throw ValidationException::withMessages([
                'participation_role' => [
                    "Aturan poin aktif untuk {$categoryName} dengan peran {$role->label()} belum diatur atau bernilai 0. Silakan hubungi Admin Utama untuk memeriksa aturan poin.",
                ],
            ]);
        }

        $periodId = null;
        if ($activity->activity_date !== null) {
            $periodId = Period::query()
                ->coveringDate($activity->activity_date)
                ->value('id');
        }

        // occurred_at = tanggal kegiatan + waktu mulai kegiatan (Asia/Jakarta)
        $occurredAt = $this->resolveActivityOccurredAt($activity);

        return PointTransaction::create([
            'member_id' => $attendance->member_id,
            'type' => PointTransactionType::Earn,
            'points' => $points,
            'attendance_id' => $attendance->id,
            'activity_id' => $activity->id,
            'period_id' => $periodId,
            'reverses_transaction_id' => null,
            'description' => mb_substr("Presensi: {$activity->title}", 0, 255),
            'reason' => null,
            'created_by' => $verifier->id,
            'occurred_at' => $occurredAt,
        ]);
    }

    private function resolveActivityOccurredAt(Activity $activity): Carbon
    {
        $dateString = $activity->activity_date?->format('Y-m-d') ?? now()->toDateString();
        $timeString = $activity->start_time ? substr((string) $activity->start_time, 0, 8) : '00:00:00';
        if (strlen($timeString) === 5) {
            $timeString .= ':00';
        }

        try {
            return Carbon::createFromFormat('Y-m-d H:i:s', "{$dateString} {$timeString}", config('app.timezone', 'Asia/Jakarta'));
        } catch (\Throwable) {
            return now();
        }
    }
}
