<?php

namespace App\Services;

use App\Enums\ActivityStatus;
use App\Enums\AttendanceStatus;
use App\Enums\Organization;
use App\Models\Activity;
use App\Models\Period;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ActivityService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly ActivityPosterService $activityPosterService,
        private readonly QRCodeService $qrCodeService,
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
     * Daftar kegiatan untuk Admin & Pengurus (termasuk draft).
     */
    public function paginateForStaff(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $query = Activity::query()
            ->with('category')
            ->orderByDesc('activity_date')
            ->orderByDesc('start_time')
            ->orderByDesc('id');

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $like = '%'.$this->escapeLike($search).'%';
            $query->where(function ($q) use ($like): void {
                $q->whereRaw("title ILIKE ? ESCAPE '\\'", [$like])
                    ->orWhereRaw("location ILIKE ? ESCAPE '\\'", [$like])
                    ->orWhereRaw("COALESCE(organizer, '') ILIKE ? ESCAPE '\\'", [$like]);
            });
        }

        $categoryId = (int) ($filters['category_id'] ?? 0);
        if ($categoryId > 0) {
            $query->where('activity_category_id', $categoryId);
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '') {
            $query->where('status', $status);
        }

        $targetOrg = trim((string) ($filters['target_organization'] ?? ''));
        if ($targetOrg !== '') {
            $query->where('target_organization', $targetOrg);
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        if ($dateFrom !== '') {
            $query->whereDate('activity_date', '>=', $dateFrom);
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));
        if ($dateTo !== '') {
            $query->whereDate('activity_date', '<=', $dateTo);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Daftar kegiatan untuk Anggota (hanya non-draft & cakupan organisasinya).
     * Tab 'upcoming' (default): tanggal >= hari ini, urut naik.
     * Tab 'history': tanggal < hari ini, urut turun.
     */
    public function paginateForMember(?Organization $memberOrganization, array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $query = Activity::query()
            ->with('category')
            ->visibleToMember($memberOrganization);

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $like = '%'.$this->escapeLike($search).'%';
            $query->where(function ($q) use ($like): void {
                $q->whereRaw("title ILIKE ? ESCAPE '\\'", [$like])
                    ->orWhereRaw("location ILIKE ? ESCAPE '\\'", [$like]);
            });
        }

        $categoryId = (int) ($filters['category_id'] ?? 0);
        if ($categoryId > 0) {
            $query->where('activity_category_id', $categoryId);
        }

        $tab = ($filters['tab'] ?? 'upcoming') === 'history' ? 'history' : 'upcoming';
        $today = now()->toDateString();

        if ($tab === 'history') {
            $query->whereDate('activity_date', '<', $today)
                ->orderByDesc('activity_date')
                ->orderByDesc('start_time')
                ->orderByDesc('id');
        } else {
            $query->whereDate('activity_date', '>=', $today)
                ->orderBy('activity_date')
                ->orderBy('start_time')
                ->orderBy('id');
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Buat kegiatan baru. Status awal hanya draft atau published.
     * created_by selalu diisi dari $actor->id.
     */
    public function createActivity(
        array $validated,
        ?UploadedFile $posterFile,
        User $actor,
        Request $request,
    ): Activity {
        $initialStatus = ($validated['submit_action'] ?? 'draft') === 'publish'
            ? ActivityStatus::Published
            : ActivityStatus::Draft;

        $newPosterPath = null;
        if ($posterFile !== null) {
            $newPosterPath = $this->activityPosterService->storeProcessedPoster($posterFile, 'poster');
        }

        try {
            return DB::transaction(function () use ($validated, $initialStatus, $newPosterPath, $actor, $request): Activity {
                $activity = new Activity([
                    'title' => $validated['title'],
                    'activity_category_id' => $validated['activity_category_id'],
                    'description' => $validated['description'] ?? null,
                    'poster_path' => $newPosterPath,
                    'activity_date' => $validated['activity_date'],
                    'start_time' => $validated['start_time'],
                    'end_time' => $validated['end_time'] ?? null,
                    'location' => $validated['location'],
                    'organizer' => $validated['organizer'] ?? null,
                    'target_organization' => $validated['target_organization'],
                    'quota' => $validated['quota'] ?? null,
                ]);

                // created_by dan status diatur eksplisit
                $activity->created_by = $actor->id;
                $activity->status = $initialStatus;
                $activity->save();

                $activity->load(['category', 'creator']);

                $this->auditLogService->record(
                    action: 'kegiatan_dibuat',
                    user: $actor,
                    description: "Membuat kegiatan '{$activity->title}' dengan status {$initialStatus->label()}.",
                    auditableType: Activity::class,
                    auditableId: $activity->id,
                    newValues: $this->extractSnapshot($activity),
                    request: $request,
                );

                if ($newPosterPath !== null) {
                    $this->auditLogService->record(
                        action: 'poster_diubah',
                        user: $actor,
                        description: "Mengunggah poster untuk kegiatan '{$activity->title}'.",
                        auditableType: Activity::class,
                        auditableId: $activity->id,
                        newValues: ['poster_path' => $newPosterPath],
                        request: $request,
                    );
                }

                return $activity;
            });
        } catch (\Throwable $e) {
            if ($newPosterPath !== null) {
                $this->activityPosterService->deletePoster($newPosterPath);
            }

            throw $e;
        }
    }

    /**
     * Perbarui kegiatan dalam DB::transaction dengan lockForUpdate.
     * Bila kegiatan sudah punya riwayat (hasHistory), kolom kategori, tanggal, dan sasaran
     * tidak boleh diubah, dan kuota tidak boleh diturunkan di bawah seatsTaken().
     */
    public function updateActivity(
        Activity $activity,
        array $validated,
        ?UploadedFile $posterFile,
        bool $removePoster,
        User $actor,
        Request $request,
    ): Activity {
        $newPosterPath = null;
        if ($posterFile !== null) {
            $newPosterPath = $this->activityPosterService->storeProcessedPoster($posterFile, 'poster');
        }

        $oldPosterToDelete = null;

        try {
            $updated = DB::transaction(function () use (
                $activity,
                $validated,
                $newPosterPath,
                $removePoster,
                $actor,
                $request,
                &$oldPosterToDelete
            ): Activity {
                /** @var Activity $locked */
                $locked = Activity::query()
                    ->whereKey($activity->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! ($locked->status?->isEditable() ?? false)) {
                    abort(403, 'Kegiatan yang sudah selesai atau dibatalkan tidak dapat diubah.');
                }

                $oldSnapshot = $this->extractSnapshot($locked);
                $oldPosterPath = $locked->poster_path;
                $hasHistory = $locked->hasHistory();

                if ($hasHistory) {
                    $this->guardLockedColumnsOnHistory($locked, $request);

                    if (isset($validated['quota']) && $validated['quota'] !== null) {
                        $seatsTaken = $locked->seatsTaken();
                        if ((int) $validated['quota'] < $seatsTaken) {
                            throw ValidationException::withMessages([
                                'quota' => ["Kuota tidak boleh lebih kecil dari jumlah kursi presensi yang sudah terpakai ({$seatsTaken} kader)."],
                            ]);
                        }
                    }
                }

                $locked->title = $validated['title'];
                $locked->description = $validated['description'] ?? null;
                $locked->start_time = $validated['start_time'];
                $locked->end_time = $validated['end_time'] ?? null;
                $locked->location = $validated['location'];
                $locked->organizer = $validated['organizer'] ?? null;
                $locked->quota = $validated['quota'] ?? null;

                // Hanya ubah kategori, tanggal, dan sasaran bila belum punya riwayat
                if (! $hasHistory) {
                    $locked->activity_category_id = $validated['activity_category_id'];
                    $locked->activity_date = $validated['activity_date'];
                    $locked->target_organization = $validated['target_organization'];
                }

                $posterChanged = false;
                if ($newPosterPath !== null) {
                    $locked->poster_path = $newPosterPath;
                    $oldPosterToDelete = $oldPosterPath;
                    $posterChanged = ($oldPosterPath !== $newPosterPath);
                } elseif ($removePoster && $oldPosterPath !== null) {
                    $locked->poster_path = null;
                    $oldPosterToDelete = $oldPosterPath;
                    $posterChanged = true;
                }

                $locked->save();
                $locked->load(['category', 'creator']);

                $newSnapshot = $this->extractSnapshot($locked);
                [$changedOld, $changedNew] = $this->computeDiff($oldSnapshot, $newSnapshot);

                if (! empty($changedNew)) {
                    $this->auditLogService->record(
                        action: 'kegiatan_diubah',
                        user: $actor,
                        description: "Memperbarui kegiatan '{$locked->title}'.",
                        auditableType: Activity::class,
                        auditableId: $locked->id,
                        oldValues: $changedOld,
                        newValues: $changedNew,
                        request: $request,
                    );
                }

                if ($posterChanged) {
                    $this->auditLogService->record(
                        action: 'poster_diubah',
                        user: $actor,
                        description: $locked->poster_path !== null
                            ? "Memperbarui poster kegiatan '{$locked->title}'."
                            : "Menghapus poster kegiatan '{$locked->title}'.",
                        auditableType: Activity::class,
                        auditableId: $locked->id,
                        oldValues: ['poster_path' => $oldPosterPath],
                        newValues: ['poster_path' => $locked->poster_path],
                        request: $request,
                    );
                }

                return $locked;
            });
        } catch (\Throwable $e) {
            if ($newPosterPath !== null) {
                $this->activityPosterService->deletePoster($newPosterPath);
            }

            throw $e;
        }

        // Hapus file poster lama SETELAH transaksi DB berhasil commit
        if ($oldPosterToDelete !== null && $oldPosterToDelete !== $newPosterPath) {
            $this->activityPosterService->deletePoster($oldPosterToDelete);
        }

        return $updated;
    }

    /**
     * Pindahkan status kegiatan sesuai peta perpindahan yang sah dengan lockForUpdate().
     */
    public function transitionStatus(
        Activity $activity,
        ActivityStatus $targetStatus,
        User $actor,
        Request $request,
    ): Activity {
        return DB::transaction(function () use ($activity, $targetStatus, $actor, $request): Activity {
            /** @var Activity $locked */
            $locked = Activity::query()
                ->whereKey($activity->id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentStatus = $locked->status;
            if ($currentStatus === null || ! $currentStatus->canTransitionTo($targetStatus)) {
                $fromLabel = $currentStatus?->label() ?? '-';
                throw ValidationException::withMessages([
                    'to' => ["Perpindahan status dari '{$fromLabel}' ke '{$targetStatus->label()}' tidak diizinkan."],
                ]);
            }

            // Guard pembatalan: tolak bila kegiatan sudah memiliki presensi approved atau transaksi poin
            if ($targetStatus === ActivityStatus::Cancelled) {
                $hasApprovedAttendance = $locked->attendances()
                    ->where('status', AttendanceStatus::Approved->value)
                    ->exists();
                $hasPointTransactions = $locked->pointTransactions()->exists();

                if ($hasApprovedAttendance || $hasPointTransactions) {
                    throw ValidationException::withMessages([
                        'to' => ['Kegiatan tidak dapat dibatalkan karena sudah memiliki presensi yang disetujui atau transaksi poin tercatat.'],
                    ]);
                }
            }

            $locked->status = $targetStatus;
            $locked->save();

            // Jika kegiatan dipindahkan ke completed atau cancelled, tutup semua sesi QR terbuka kegiatan itu
            if (in_array($targetStatus, [ActivityStatus::Completed, ActivityStatus::Cancelled], true)) {
                $this->qrCodeService->closeOpenSessionsForActivity($locked->id);
            }

            $this->auditLogService->record(
                action: 'kegiatan_status_diubah',
                user: $actor,
                description: "Mengubah status kegiatan '{$locked->title}' dari {$currentStatus->label()} menjadi {$targetStatus->label()}.",
                auditableType: Activity::class,
                auditableId: $locked->id,
                oldValues: ['status' => $currentStatus->value],
                newValues: ['status' => $targetStatus->value],
                request: $request,
            );

            return $locked;
        });
    }

    /**
     * Hapus kegiatan (soft delete) hanya jika masih berstatus draft dan belum memiliki
     * presensi, transaksi poin, maupun sesi QR.
     */
    public function deleteActivity(Activity $activity, User $actor, Request $request): void
    {
        DB::transaction(function () use ($activity, $actor, $request): void {
            /** @var Activity $locked */
            $locked = Activity::query()
                ->whereKey($activity->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== ActivityStatus::Draft) {
                throw ValidationException::withMessages([
                    'delete' => ['Hanya kegiatan berstatus Draft yang dapat dihapus.'],
                ]);
            }

            if ($locked->hasHistory()) {
                throw ValidationException::withMessages([
                    'delete' => ['Kegiatan tidak dapat dihapus karena sudah memiliki riwayat presensi, sesi QR, atau transaksi poin.'],
                ]);
            }

            $snapshot = $this->extractSnapshot($locked);
            $title = $locked->title;
            $id = $locked->id;

            $locked->delete();

            $this->auditLogService->record(
                action: 'kegiatan_dihapus',
                user: $actor,
                description: "Menghapus kegiatan draft '{$title}'.",
                auditableType: Activity::class,
                auditableId: $id,
                oldValues: $snapshot,
                request: $request,
            );
        });
    }

    /**
     * Periksa apakah tanggal kegiatan masuk ke dalam salah satu periode kepengurusan.
     * Mengembalikan pesan peringatan non-blokir jika tidak tercakup, atau null jika tercakup.
     */
    public function getPeriodCoverageWarning(Activity $activity): ?string
    {
        if ($activity->activity_date === null) {
            return null;
        }

        if (! Period::query()->exists()) {
            return 'Belum ada data Periode Kepengurusan yang terdaftar di sistem. Pastikan periode kepengurusan telah diatur sebelum verifikasi presensi dan pencatatan poin.';
        }

        $covered = Period::query()
            ->coveringDate($activity->activity_date)
            ->exists();

        if (! $covered) {
            $formattedDate = $activity->activity_date->format('d-m-Y');

            return "Tanggal kegiatan ({$formattedDate}) tidak masuk dalam rentang tanggal Periode Kepengurusan mana pun.";
        }

        return null;
    }

    /**
     * Jika kegiatan sudah punya riwayat tetapi request tetap mengirimkan nilai kategori,
     * tanggal, atau organisasi sasaran yang berbeda dari DB, tolak dengan error validasi.
     */
    private function guardLockedColumnsOnHistory(Activity $locked, Request $request): void
    {
        $errors = [];

        if ($request->filled('activity_category_id')) {
            $reqCategoryId = (int) $request->input('activity_category_id');
            if ($reqCategoryId !== (int) $locked->activity_category_id) {
                $errors['activity_category_id'] = ['Kategori kegiatan tidak dapat diubah karena kegiatan sudah memiliki riwayat presensi, sesi QR, atau poin.'];
            }
        }

        if ($request->filled('activity_date')) {
            try {
                $reqDate = Carbon::parse((string) $request->input('activity_date'))->format('Y-m-d');
            } catch (\Throwable) {
                $reqDate = (string) $request->input('activity_date');
            }
            $dbDate = $locked->activity_date?->format('Y-m-d');
            if ($reqDate !== $dbDate) {
                $errors['activity_date'] = ['Tanggal kegiatan tidak dapat diubah karena kegiatan sudah memiliki riwayat presensi, sesi QR, atau poin.'];
            }
        }

        if ($request->filled('target_organization')) {
            $reqTarget = strtoupper(trim((string) $request->input('target_organization')));
            $dbTarget = $locked->target_organization?->value;
            if ($reqTarget !== $dbTarget) {
                $errors['target_organization'] = ['Organisasi sasaran tidak dapat diubah karena kegiatan sudah memiliki riwayat presensi, sesi QR, atau poin.'];
            }
        }

        if (! empty($errors)) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function extractSnapshot(Activity $activity): array
    {
        return [
            'title' => $activity->title,
            'activity_category_id' => (int) $activity->activity_category_id,
            'description' => $activity->description,
            'activity_date' => $activity->activity_date?->format('Y-m-d'),
            'start_time' => $activity->start_time ? substr((string) $activity->start_time, 0, 5) : null,
            'end_time' => $activity->end_time ? substr((string) $activity->end_time, 0, 5) : null,
            'location' => $activity->location,
            'organizer' => $activity->organizer,
            'target_organization' => $activity->target_organization?->value,
            'quota' => $activity->quota,
            'status' => $activity->status?->value,
        ];
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function computeDiff(array $old, array $new): array
    {
        $changedOld = [];
        $changedNew = [];

        foreach ($new as $key => $newVal) {
            $oldVal = $old[$key] ?? null;
            if ($oldVal !== $newVal) {
                $changedOld[$key] = $oldVal;
                $changedNew[$key] = $newVal;
            }
        }

        return [$changedOld, $changedNew];
    }
}
