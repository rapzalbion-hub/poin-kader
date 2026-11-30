<?php

namespace App\Services;

use App\Enums\ActivityStatus;
use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Enums\ParticipationRole;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\QrAttendanceSession;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator as ConcretePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public const SCAN_USER_MAX_PER_MIN = 10;

    public const SCAN_IP_MAX_PER_MIN = 30;

    public const BAD_CODE_USER_MAX_PER_10_MIN = 5;

    public const BAD_CODE_IP_MAX_PER_10_MIN = 20;

    public function __construct(
        private readonly QRCodeService $qrCodeService,
        private readonly PointService $pointService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function escapeLike(string $search): string
    {
        return str_replace(
            ['\\', '%', '_'],
            ['\\\\', '\\%', '\\_'],
            trim($search)
        );
    }

    /**
     * Daftar verifikasi presensi untuk Admin & Pengurus.
     */
    public function paginateForVerification(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = Attendance::query()
            ->with([
                'member.user',
                'activity.category',
                'earnTransaction',
                'verifier',
            ])
            ->orderByDesc('scanned_at')
            ->orderByDesc('id');

        $status = trim((string) ($filters['status'] ?? 'pending'));
        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        $activityId = (int) ($filters['activity_id'] ?? 0);
        if ($activityId > 0) {
            $query->where('activity_id', $activityId);
        }

        $organization = strtoupper(trim((string) ($filters['organization'] ?? '')));
        if (in_array($organization, ['IPNU', 'IPPNU'], true)) {
            $query->whereHas('member', function ($mq) use ($organization): void {
                $mq->where('organization', $organization);
            });
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $query->whereDate('scanned_at', '>=', $dateFrom);
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $query->whereDate('scanned_at', '<=', $dateTo);
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $like = '%'.$this->escapeLike($search).'%';
            $query->whereHas('member', function ($mq) use ($like): void {
                $mq->whereRaw("COALESCE(nia, '') ILIKE ? ESCAPE '\\'", [$like])
                    ->orWhereHas('user', function ($uq) use ($like): void {
                        $uq->whereRaw("name ILIKE ? ESCAPE '\\'", [$like])
                            ->orWhereRaw("username ILIKE ? ESCAPE '\\'", [$like]);
                    });
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Daftar riwayat presensi milik pengguna yang sedang login.
     */
    public function paginateOwnAttendances(User $user, array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $user->loadMissing('member');
        $member = $user->member;

        if ($member === null) {
            return new ConcretePaginator([], 0, $perPage, 1, [
                'path' => request()->url(),
                'query' => request()->query(),
            ]);
        }

        $query = Attendance::query()
            ->with(['activity.category', 'earnTransaction'])
            ->where('member_id', $member->id)
            ->orderByDesc('scanned_at')
            ->orderByDesc('id');

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '') {
            $query->where('status', $status);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Pratinjau sesi dari parameter query ?t=... pada halaman GET scan.index.
     * HANYA BACA: tidak boleh menulis atau mengubah data di database.
     *
     * @return array{valid: bool, error: ?string, session: ?QrAttendanceSession, activity: ?Activity, existing_attendance: ?Attendance, remaining_seconds: int}
     */
    public function previewSessionByToken(string $rawToken, User $user): array
    {
        $user->loadMissing('member');
        $member = $user->member;

        if ($member === null) {
            return [
                'valid' => false,
                'error' => 'Profil keanggotaan belum lengkap, hubungi pengurus.',
                'session' => null,
                'activity' => null,
                'existing_attendance' => null,
                'remaining_seconds' => 0,
            ];
        }

        $session = $this->qrCodeService->findSessionByToken($rawToken);
        if ($session === null) {
            return [
                'valid' => false,
                'error' => 'QR atau kode tidak valid.',
                'session' => null,
                'activity' => null,
                'existing_attendance' => null,
                'remaining_seconds' => 0,
            ];
        }

        $activity = $session->activity;
        if ($activity === null || $activity->trashed()) {
            return [
                'valid' => false,
                'error' => 'QR atau kode tidak valid.',
                'session' => null,
                'activity' => null,
                'existing_attendance' => null,
                'remaining_seconds' => 0,
            ];
        }

        if (! $session->isOpen() || ! in_array($activity->status, [ActivityStatus::Published, ActivityStatus::Ongoing], true)) {
            return [
                'valid' => false,
                'error' => 'Sesi presensi sudah berakhir.',
                'session' => $session,
                'activity' => $activity,
                'existing_attendance' => null,
                'remaining_seconds' => 0,
            ];
        }

        if ($member->organization === null || ! ($activity->target_organization?->includes($member->organization) ?? false)) {
            return [
                'valid' => false,
                'error' => 'Kegiatan ini tidak ditujukan untuk organisasi keanggotaan Anda.',
                'session' => null,
                'activity' => null,
                'existing_attendance' => null,
                'remaining_seconds' => 0,
            ];
        }

        $existingAttendance = Attendance::query()
            ->where('activity_id', $activity->id)
            ->where('member_id', $member->id)
            ->first();

        $remainingSeconds = max(0, (int) now()->diffInSeconds($session->expires_at, false));

        return [
            'valid' => true,
            'error' => null,
            'session' => $session,
            'activity' => $activity,
            'existing_attendance' => $existingAttendance,
            'remaining_seconds' => $remainingSeconds,
        ];
    }

    /**
     * Kirim presensi (via token QR atau kode manual).
     *
     * @return array{created: bool, attendance: Attendance}
     */
    public function submit(
        User $user,
        ?string $rawToken,
        ?string $rawManualCode,
        Request $request,
    ): array {
        $isManualCode = ($rawManualCode !== null && trim($rawManualCode) !== '');
        $ip = (string) $request->ip();

        // 1. Cek RateLimiter manual SEBELUM menyentuh database
        $this->checkScanRateLimits($user->id, $ip, $isManualCode);

        $user->loadMissing('member');
        $member = $user->member;

        if ($member === null) {
            throw ValidationException::withMessages([
                'scan' => ['Profil keanggotaan belum lengkap, hubungi pengurus.'],
            ]);
        }

        // 2. Temukan sesi dari hash token atau HMAC kode manual
        if ($isManualCode) {
            $method = AttendanceMethod::ManualCode;
            $session = $this->qrCodeService->findSessionByManualCode((string) $rawManualCode);

            if ($session === null) {
                $this->hitWrongManualCode($user->id, $ip);

                throw ValidationException::withMessages([
                    'manual_code' => ['QR atau kode tidak valid.'],
                ]);
            }
        } else {
            $method = AttendanceMethod::Qr;
            $session = $this->qrCodeService->findSessionByToken((string) $rawToken);

            if ($session === null) {
                throw ValidationException::withMessages([
                    'scan' => ['QR atau kode tidak valid.'],
                ]);
            }
        }

        if (! $session->isOpen()) {
            throw ValidationException::withMessages([
                $isManualCode ? 'manual_code' : 'scan' => ['Sesi presensi sudah berakhir.'],
            ]);
        }

        // 3. Validasi & simpan di bawah lockForUpdate pada baris Activity
        try {
            return DB::transaction(function () use ($session, $member, $method, $isManualCode, $request): array {
                /** @var Activity|null $lockedActivity */
                $lockedActivity = Activity::query()
                    ->whereKey($session->activity_id)
                    ->lockForUpdate()
                    ->first();

                if ($lockedActivity === null || $lockedActivity->trashed()) {
                    throw ValidationException::withMessages([
                        $isManualCode ? 'manual_code' : 'scan' => ['QR atau kode tidak valid.'],
                    ]);
                }

                // Cek ulang status sesi & kegiatan di bawah lock
                $freshSession = QrAttendanceSession::query()->find($session->id);
                if ($freshSession === null || ! $freshSession->isOpen()) {
                    throw ValidationException::withMessages([
                        $isManualCode ? 'manual_code' : 'scan' => ['Sesi presensi sudah berakhir.'],
                    ]);
                }

                if (! in_array($lockedActivity->status, [ActivityStatus::Published, ActivityStatus::Ongoing], true)) {
                    throw ValidationException::withMessages([
                        $isManualCode ? 'manual_code' : 'scan' => ['Sesi presensi sudah berakhir.'],
                    ]);
                }

                if ($member->organization === null || ! ($lockedActivity->target_organization?->includes($member->organization) ?? false)) {
                    throw ValidationException::withMessages([
                        $isManualCode ? 'manual_code' : 'scan' => ['Kegiatan ini tidak ditujukan untuk organisasi keanggotaan Anda.'],
                    ]);
                }

                // Cek apakah sudah pernah presensi pada kegiatan ini
                $existing = Attendance::query()
                    ->with('activity')
                    ->where('activity_id', $lockedActivity->id)
                    ->where('member_id', $member->id)
                    ->first();

                if ($existing !== null) {
                    return [
                        'created' => false,
                        'attendance' => $existing,
                    ];
                }

                // Cek kuota kegiatan (pending + approved)
                if ($lockedActivity->quota !== null && $lockedActivity->seatsTaken() >= $lockedActivity->quota) {
                    throw ValidationException::withMessages([
                        $isManualCode ? 'manual_code' : 'scan' => ['Kuota peserta untuk kegiatan ini sudah penuh.'],
                    ]);
                }

                $attendance = new Attendance([
                    'activity_id' => $lockedActivity->id,
                    'member_id' => $member->id,
                    'qr_session_id' => $freshSession->id,
                    'participation_role' => ParticipationRole::Peserta,
                    'method' => $method,
                    'scanned_at' => now(),
                    'ip_address' => $request->ip(),
                ]);

                // Status diatur eksplisit (tidak fillable)
                $attendance->status = AttendanceStatus::Pending;
                $attendance->save();

                $attendance->setRelation('activity', $lockedActivity);

                return [
                    'created' => true,
                    'attendance' => $attendance,
                ];
            });
        } catch (UniqueConstraintViolationException|QueryException $e) {
            if ($this->isUniqueViolation($e)) {
                $existing = Attendance::query()
                    ->with('activity')
                    ->where('activity_id', $session->activity_id)
                    ->where('member_id', $member->id)
                    ->first();

                if ($existing !== null) {
                    return [
                        'created' => false,
                        'attendance' => $existing,
                    ];
                }
            }

            throw $e;
        }
    }

    /**
     * Setujui presensi dalam DB::transaction.
     * Urutan lock konsisten: Activity dulu, baru Attendance.
     *
     * @return array{processed: bool, message: string, attendance: Attendance}
     */
    public function approve(
        Attendance $attendance,
        ParticipationRole $role,
        User $verifier,
        Request $request,
    ): array {
        try {
            return DB::transaction(function () use ($attendance, $role, $verifier, $request): array {
                // 1. Kunci baris Activity terlebih dahulu
                /** @var Activity $lockedActivity */
                $lockedActivity = Activity::query()
                    ->with('category')
                    ->whereKey($attendance->activity_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // 2. Kunci baris Attendance
                /** @var Attendance $lockedAttendance */
                $lockedAttendance = Attendance::query()
                    ->with('member.user')
                    ->whereKey($attendance->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $lockedAttendance->isPending()) {
                    return [
                        'processed' => false,
                        'message' => 'Presensi ini sudah diproses sebelumnya.',
                        'attendance' => $lockedAttendance,
                    ];
                }

                if ($lockedAttendance->member?->user_id === $verifier->id) {
                    throw ValidationException::withMessages([
                        'approve' => ['Anda tidak dapat memverifikasi presensi milik Anda sendiri.'],
                    ]);
                }

                if (in_array($lockedActivity->status, [ActivityStatus::Draft, ActivityStatus::Cancelled], true)) {
                    throw ValidationException::withMessages([
                        'approve' => ['Presensi tidak dapat disetujui karena kegiatan berstatus Draft atau telah Dibatalkan.'],
                    ]);
                }

                // Tentukan & catat transaksi poin EARN (melempar ValidationException bila aturan poin tidak ada / <= 0)
                $transaction = $this->pointService->awardForAttendance(
                    attendance: $lockedAttendance,
                    activity: $lockedActivity,
                    role: $role,
                    verifier: $verifier,
                );

                $lockedAttendance->participation_role = $role;
                $lockedAttendance->status = AttendanceStatus::Approved;
                $lockedAttendance->verified_by = $verifier->id;
                $lockedAttendance->verified_at = now();
                $lockedAttendance->rejection_reason = null;
                $lockedAttendance->save();

                $memberName = $lockedAttendance->member?->user?->name ?? "Member #{$lockedAttendance->member_id}";

                $this->auditLogService->record(
                    action: 'presensi_disetujui',
                    user: $verifier,
                    description: "Menyetujui presensi {$memberName} pada kegiatan '{$lockedActivity->title}' sebagai {$role->label()} (+{$transaction->points} poin).",
                    auditableType: Attendance::class,
                    auditableId: $lockedAttendance->id,
                    oldValues: [
                        'status' => AttendanceStatus::Pending->value,
                    ],
                    newValues: [
                        'status' => AttendanceStatus::Approved->value,
                        'participation_role' => $role->value,
                        'points' => $transaction->points,
                        'activity_id' => $lockedActivity->id,
                        'member_id' => $lockedAttendance->member_id,
                    ],
                    request: $request,
                );

                return [
                    'processed' => true,
                    'message' => "Presensi {$memberName} berhasil disetujui (+{$transaction->points} poin).",
                    'attendance' => $lockedAttendance,
                ];
            });
        } catch (UniqueConstraintViolationException|QueryException $e) {
            if ($this->isUniqueViolation($e)) {
                return [
                    'processed' => false,
                    'message' => 'Presensi ini sudah diproses sebelumnya.',
                    'attendance' => $attendance->fresh() ?? $attendance,
                ];
            }

            throw $e;
        }
    }

    /**
     * Tolak presensi dalam DB::transaction.
     * Urutan lock konsisten: Activity dulu, baru Attendance.
     *
     * @return array{processed: bool, message: string, attendance: Attendance}
     */
    public function reject(
        Attendance $attendance,
        string $reason,
        User $verifier,
        Request $request,
    ): array {
        $cleanedReason = trim($reason);

        return DB::transaction(function () use ($attendance, $cleanedReason, $verifier, $request): array {
            /** @var Activity $lockedActivity */
            $lockedActivity = Activity::query()
                ->whereKey($attendance->activity_id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var Attendance $lockedAttendance */
            $lockedAttendance = Attendance::query()
                ->with('member.user')
                ->whereKey($attendance->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedAttendance->isPending()) {
                return [
                    'processed' => false,
                    'message' => 'Presensi ini sudah diproses sebelumnya.',
                    'attendance' => $lockedAttendance,
                ];
            }

            if ($lockedAttendance->member?->user_id === $verifier->id) {
                throw ValidationException::withMessages([
                    'rejection_reason' => ['Anda tidak dapat memverifikasi presensi milik Anda sendiri.'],
                ]);
            }

            $lockedAttendance->status = AttendanceStatus::Rejected;
            $lockedAttendance->verified_by = $verifier->id;
            $lockedAttendance->verified_at = now();
            $lockedAttendance->rejection_reason = $cleanedReason;
            $lockedAttendance->save();

            $memberName = $lockedAttendance->member?->user?->name ?? "Member #{$lockedAttendance->member_id}";

            $this->auditLogService->record(
                action: 'presensi_ditolak',
                user: $verifier,
                description: "Menolak presensi {$memberName} pada kegiatan '{$lockedActivity->title}'.",
                auditableType: Attendance::class,
                auditableId: $lockedAttendance->id,
                oldValues: [
                    'status' => AttendanceStatus::Pending->value,
                ],
                newValues: [
                    'status' => AttendanceStatus::Rejected->value,
                    'rejection_reason' => $cleanedReason,
                    'activity_id' => $lockedActivity->id,
                    'member_id' => $lockedAttendance->member_id,
                ],
                request: $request,
            );

            return [
                'processed' => true,
                'message' => "Presensi {$memberName} telah ditolak.",
                'attendance' => $lockedAttendance,
            ];
        });
    }

    /**
     * Buka kembali presensi yang sebelumnya ditolak (kembali ke status pending).
     * Urutan lock konsisten: Activity dulu, baru Attendance.
     *
     * @return array{processed: bool, message: string, attendance: Attendance}
     */
    public function reopen(
        Attendance $attendance,
        User $verifier,
        Request $request,
    ): array {
        return DB::transaction(function () use ($attendance, $verifier, $request): array {
            /** @var Activity $lockedActivity */
            $lockedActivity = Activity::query()
                ->whereKey($attendance->activity_id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var Attendance $lockedAttendance */
            $lockedAttendance = Attendance::query()
                ->with('member.user')
                ->whereKey($attendance->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedAttendance->isRejected()) {
                return [
                    'processed' => false,
                    'message' => 'Hanya presensi berstatus Ditolak yang dapat dibuka kembali.',
                    'attendance' => $lockedAttendance,
                ];
            }

            if ($lockedAttendance->member?->user_id === $verifier->id) {
                throw ValidationException::withMessages([
                    'reopen' => ['Anda tidak dapat membuka kembali presensi milik Anda sendiri.'],
                ]);
            }

            $oldValues = [
                'status' => $lockedAttendance->status->value,
                'rejection_reason' => $lockedAttendance->rejection_reason,
                'verified_by' => $lockedAttendance->verified_by,
                'verified_at' => $lockedAttendance->verified_at?->format('Y-m-d H:i:s'),
            ];

            $lockedAttendance->status = AttendanceStatus::Pending;
            $lockedAttendance->rejection_reason = null;
            $lockedAttendance->verified_by = null;
            $lockedAttendance->verified_at = null;
            $lockedAttendance->save();

            $memberName = $lockedAttendance->member?->user?->name ?? "Member #{$lockedAttendance->member_id}";

            $this->auditLogService->record(
                action: 'presensi_dibuka_kembali',
                user: $verifier,
                description: "Membuka kembali presensi {$memberName} pada kegiatan '{$lockedActivity->title}' menjadi Menunggu.",
                auditableType: Attendance::class,
                auditableId: $lockedAttendance->id,
                oldValues: $oldValues,
                newValues: [
                    'status' => AttendanceStatus::Pending->value,
                    'rejection_reason' => null,
                    'verified_by' => null,
                    'verified_at' => null,
                ],
                request: $request,
            );

            return [
                'processed' => true,
                'message' => "Presensi {$memberName} berhasil dibuka kembali menjadi Menunggu Verifikasi.",
                'attendance' => $lockedAttendance,
            ];
        });
    }

    /**
     * Cek dan hitung rate limit percobaan presensi sebelum query database.
     */
    private function checkScanRateLimits(int $userId, string $ip, bool $isManualCode): void
    {
        $userScanKey = "scan:attempt:user:{$userId}";
        $ipScanKey = "scan:attempt:ip:{$ip}";
        $userBadCodeKey = "scan:badcode:user:{$userId}";
        $ipBadCodeKey = "scan:badcode:ip:{$ip}";

        if ($isManualCode) {
            if (RateLimiter::tooManyAttempts($ipBadCodeKey, self::BAD_CODE_IP_MAX_PER_10_MIN)) {
                $seconds = RateLimiter::availableIn($ipBadCodeKey);
                throw ValidationException::withMessages([
                    'manual_code' => ["Terlalu banyak kode manual yang salah dari alamat IP ini. Silakan coba lagi dalam {$seconds} detik."],
                ]);
            }

            if (RateLimiter::tooManyAttempts($userBadCodeKey, self::BAD_CODE_USER_MAX_PER_10_MIN)) {
                $seconds = RateLimiter::availableIn($userBadCodeKey);
                throw ValidationException::withMessages([
                    'manual_code' => ["Terlalu banyak percobaan kode manual yang salah. Silakan coba lagi dalam {$seconds} detik."],
                ]);
            }
        }

        if (RateLimiter::tooManyAttempts($ipScanKey, self::SCAN_IP_MAX_PER_MIN)) {
            $seconds = RateLimiter::availableIn($ipScanKey);
            throw ValidationException::withMessages([
                $isManualCode ? 'manual_code' : 'scan' => ["Terlalu banyak percobaan presensi dari jaringan ini. Silakan tunggu {$seconds} detik."],
            ]);
        }

        if (RateLimiter::tooManyAttempts($userScanKey, self::SCAN_USER_MAX_PER_MIN)) {
            $seconds = RateLimiter::availableIn($userScanKey);
            throw ValidationException::withMessages([
                $isManualCode ? 'manual_code' : 'scan' => ["Terlalu banyak percobaan presensi. Silakan tunggu {$seconds} detik."],
            ]);
        }

        RateLimiter::hit($ipScanKey, 60);
        RateLimiter::hit($userScanKey, 60);
    }

    private function hitWrongManualCode(int $userId, string $ip): void
    {
        RateLimiter::hit("scan:badcode:ip:{$ip}", 600);
        RateLimiter::hit("scan:badcode:user:{$userId}", 600);
    }

    private function isUniqueViolation(\Throwable $e): bool
    {
        if ($e instanceof UniqueConstraintViolationException) {
            return true;
        }

        if ($e instanceof QueryException) {
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());

            return $sqlState === '23505';
        }

        return false;
    }
}
