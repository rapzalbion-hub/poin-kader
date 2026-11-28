<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class UserManagementService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly ProfilePhotoService $profilePhotoService,
    ) {}

    /**
     * Escape karakter wildcard % dan _ untuk pencarian ILIKE yang aman.
     */
    public function escapeLike(string $search): string
    {
        return str_replace(
            ['\\', '%', '_'],
            ['\\\\', '\\%', '\\_'],
            trim($search)
        );
    }

    /**
     * Daftar akun Pengurus dengan pencarian & filter status.
     */
    public function paginatePengurus(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $query = User::query()
            ->ofRole(UserRole::Pengurus)
            ->with('member')
            ->orderBy('name');

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $like = '%'.$this->escapeLike($search).'%';
            $query->where(function ($q) use ($like): void {
                $q->whereRaw("name ILIKE ? ESCAPE '\\'", [$like])
                    ->orWhereRaw("username ILIKE ? ESCAPE '\\'", [$like])
                    ->orWhereRaw("COALESCE(email, '') ILIKE ? ESCAPE '\\'", [$like])
                    ->orWhereHas('member', function ($mq) use ($like): void {
                        $mq->whereRaw("COALESCE(position, '') ILIKE ? ESCAPE '\\'", [$like]);
                    });
            });
        }

        $status = (string) ($filters['status'] ?? '');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Daftar akun Anggota dengan pencarian, filter organisasi, dan filter status.
     */
    public function paginateMembers(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $query = User::query()
            ->ofRole(UserRole::Anggota)
            ->with('member')
            ->orderBy('name');

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $like = '%'.$this->escapeLike($search).'%';
            $query->where(function ($q) use ($like): void {
                $q->whereRaw("name ILIKE ? ESCAPE '\\'", [$like])
                    ->orWhereRaw("username ILIKE ? ESCAPE '\\'", [$like])
                    ->orWhereRaw("COALESCE(email, '') ILIKE ? ESCAPE '\\'", [$like])
                    ->orWhereHas('member', function ($mq) use ($like): void {
                        $mq->whereRaw("COALESCE(nia, '') ILIKE ? ESCAPE '\\'", [$like]);
                    });
            });
        }

        $organization = strtoupper(trim((string) ($filters['organization'] ?? '')));
        if (in_array($organization, ['IPNU', 'IPPNU'], true)) {
            $query->whereHas('member', function ($mq) use ($organization): void {
                $mq->where('organization', $organization);
            });
        }

        $status = (string) ($filters['status'] ?? '');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Hitung ringkasan aktivitas akun (total poin & jumlah presensi disetujui) dalam 1 query hemat.
     *
     * @return array{total_points: int, approved_attendances: int}
     */
    public function getAccountActivitySummary(User $targetUser): array
    {
        $memberId = $targetUser->member?->id;
        if ($memberId === null) {
            return [
                'total_points' => 0,
                'approved_attendances' => 0,
            ];
        }

        $row = DB::selectOne(
            'SELECT
                (SELECT COALESCE(SUM(points), 0) FROM point_transactions WHERE member_id = ?) AS total_points,
                (SELECT COUNT(*) FROM attendances WHERE member_id = ? AND status = ?) AS approved_attendances',
            [
                $memberId,
                $memberId,
                AttendanceStatus::Approved->value,
            ]
        );

        return [
            'total_points' => (int) ($row->total_points ?? 0),
            'approved_attendances' => (int) ($row->approved_attendances ?? 0),
        ];
    }

    /**
     * Buat akun baru (Pengurus atau Anggota) beserta baris Member dalam 1 transaksi DB.
     * Role diatur secara eksplisit dari parameter $role, BUKAN dari input request.
     */
    public function createAccountWithMember(
        UserRole $role,
        array $validated,
        ?UploadedFile $photoFile,
        User $actor,
        Request $request,
    ): User {
        if ($role === UserRole::Admin) {
            throw new InvalidArgumentException('Pembuatan akun Admin Utama tidak diizinkan melalui layanan ini.');
        }

        $newPhotoPath = null;
        if ($photoFile !== null) {
            $newPhotoPath = $this->profilePhotoService->storeProcessedPhoto($photoFile, 'photo');
        }

        try {
            return DB::transaction(function () use ($role, $validated, $newPhotoPath, $actor, $request): User {
                $user = new User([
                    'name' => $validated['name'],
                    'username' => $validated['username'],
                    'email' => $validated['email'] ?? null,
                    'phone' => $validated['phone'] ?? null,
                    'password' => $validated['password'],
                ]);

                // Role dan is_active diatur eksplisit
                $user->role = $role;
                $user->is_active = (bool) ($validated['is_active'] ?? true);
                $user->save();

                $user->member()->create([
                    'nia' => $validated['nia'] ?? null,
                    'gender' => $validated['gender'],
                    'organization' => $validated['organization'],
                    'position' => $validated['position'] ?? ($role === UserRole::Anggota ? 'Anggota' : null),
                    'address' => $validated['address'] ?? null,
                    'join_date' => $validated['join_date'],
                    'photo_path' => $newPhotoPath,
                ]);

                $user->load('member');

                $this->auditLogService->record(
                    action: 'akun_dibuat',
                    user: $actor,
                    description: "Membuat akun {$role->label()}: {$user->name} ({$user->username}).",
                    auditableType: User::class,
                    auditableId: $user->id,
                    newValues: $this->extractSafeAuditSnapshot($user),
                    request: $request,
                );

                return $user;
            });
        } catch (QueryException $e) {
            if ($newPhotoPath !== null) {
                $this->profilePhotoService->deletePhoto($newPhotoPath);
            }

            $this->rethrowUniqueViolationAsValidation($e);
            throw $e;
        } catch (\Throwable $e) {
            if ($newPhotoPath !== null) {
                $this->profilePhotoService->deletePhoto($newPhotoPath);
            }

            throw $e;
        }
    }

    /**
     * Perbarui data akun (Pengurus atau Anggota) beserta baris Member.
     * Jika akun belum punya baris members (mis. akun uji lama), buat lewat updateOrCreate.
     */
    public function updateAccountWithMember(
        User $targetUser,
        array $validated,
        ?UploadedFile $photoFile,
        User $actor,
        Request $request,
    ): User {
        if ($targetUser->isAdmin()) {
            throw new InvalidArgumentException('Akun Admin Utama tidak memiliki profil keanggotaan.');
        }

        $targetUser->loadMissing('member');
        $oldSnapshot = $this->extractSafeAuditSnapshot($targetUser);
        $oldPhotoPath = $targetUser->member?->photo_path;

        $newPhotoPath = null;
        if ($photoFile !== null) {
            $newPhotoPath = $this->profilePhotoService->storeProcessedPhoto($photoFile, 'photo');
        }

        try {
            $updatedUser = DB::transaction(function () use ($targetUser, $validated, $newPhotoPath, $oldPhotoPath, $oldSnapshot, $actor, $request): User {
                $targetUser->fill([
                    'name' => $validated['name'],
                    'username' => $validated['username'],
                    'email' => $validated['email'] ?? null,
                    'phone' => $validated['phone'] ?? null,
                ]);

                if (array_key_exists('is_active', $validated) && $actor->id !== $targetUser->id) {
                    $newActive = (bool) $validated['is_active'];
                    if ($targetUser->is_active && ! $newActive) {
                        DB::table('sessions')->where('user_id', $targetUser->id)->delete();
                    }
                    $targetUser->is_active = $newActive;
                }

                $targetUser->save();

                $memberPayload = [
                    'gender' => $validated['gender'],
                    'organization' => $validated['organization'],
                    'address' => $validated['address'] ?? null,
                    'join_date' => $validated['join_date'],
                ];

                if (array_key_exists('nia', $validated)) {
                    $memberPayload['nia'] = $validated['nia'];
                }

                if (array_key_exists('position', $validated)) {
                    $memberPayload['position'] = $validated['position'];
                } elseif ($targetUser->member === null && $targetUser->isAnggota()) {
                    $memberPayload['position'] = 'Anggota';
                }

                if ($newPhotoPath !== null) {
                    $memberPayload['photo_path'] = $newPhotoPath;
                }

                $targetUser->member()->updateOrCreate(
                    ['user_id' => $targetUser->id],
                    $memberPayload
                );

                $targetUser->unsetRelation('member');
                $targetUser->load('member');

                $newSnapshot = $this->extractSafeAuditSnapshot($targetUser);
                [$changedOld, $changedNew] = $this->computeDiff($oldSnapshot, $newSnapshot);

                if (! empty($changedNew)) {
                    $this->auditLogService->record(
                        action: 'akun_diubah',
                        user: $actor,
                        description: "Memperbarui data akun {$targetUser->role->label()}: {$targetUser->name} ({$targetUser->username}).",
                        auditableType: User::class,
                        auditableId: $targetUser->id,
                        oldValues: $changedOld,
                        newValues: $changedNew,
                        request: $request,
                    );
                }

                if ($newPhotoPath !== null && $oldPhotoPath !== $newPhotoPath) {
                    $this->auditLogService->record(
                        action: 'foto_diubah',
                        user: $actor,
                        description: "Memperbarui foto profil untuk {$targetUser->name} ({$targetUser->username}).",
                        auditableType: User::class,
                        auditableId: $targetUser->id,
                        request: $request,
                    );
                }

                return $targetUser;
            });
        } catch (QueryException $e) {
            if ($newPhotoPath !== null) {
                $this->profilePhotoService->deletePhoto($newPhotoPath);
            }

            $this->rethrowUniqueViolationAsValidation($e);
            throw $e;
        } catch (\Throwable $e) {
            if ($newPhotoPath !== null) {
                $this->profilePhotoService->deletePhoto($newPhotoPath);
            }

            throw $e;
        }

        // Hapus file foto lama SETELAH transaksi DB sukses
        if ($newPhotoPath !== null && $oldPhotoPath !== null && $oldPhotoPath !== $newPhotoPath) {
            $this->profilePhotoService->deletePhoto($oldPhotoPath);
        }

        return $updatedUser;
    }

    /**
     * Toggle status aktif / nonaktif akun.
     */
    public function toggleStatus(User $targetUser, User $actor, Request $request): User
    {
        if ($actor->id === $targetUser->id) {
            throw ValidationException::withMessages([
                'status' => ['Anda tidak dapat menonaktifkan akun Anda sendiri.'],
            ]);
        }

        if ($targetUser->isAdmin() && $targetUser->is_active) {
            $activeAdminCount = User::query()
                ->ofRole(UserRole::Admin)
                ->active()
                ->count();

            if ($activeAdminCount <= 1) {
                throw ValidationException::withMessages([
                    'status' => ['Tidak dapat menonaktifkan Admin Utama terakhir yang aktif.'],
                ]);
            }
        }

        return DB::transaction(function () use ($targetUser, $actor, $request): User {
            $oldStatus = (bool) $targetUser->is_active;
            $newStatus = ! $oldStatus;

            $targetUser->is_active = $newStatus;
            if (! $newStatus) {
                $targetUser->setRememberToken(Str::random(60));
                DB::table('sessions')->where('user_id', $targetUser->id)->delete();
            }
            $targetUser->save();

            $action = $newStatus ? 'akun_diaktifkan' : 'akun_dinonaktifkan';
            $desc = $newStatus
                ? "Mengaktifkan akun {$targetUser->name} ({$targetUser->username})."
                : "Menonaktifkan akun {$targetUser->name} ({$targetUser->username}).";

            $this->auditLogService->record(
                action: $action,
                user: $actor,
                description: $desc,
                auditableType: User::class,
                auditableId: $targetUser->id,
                oldValues: ['is_active' => $oldStatus],
                newValues: ['is_active' => $newStatus],
                request: $request,
            );

            return $targetUser;
        });
    }

    /**
     * Atur ulang password akun lain oleh Admin/Pengurus.
     * Password tidak pernah dicatat ke audit log, flash session, atau log.
     */
    public function resetOtherAccountPassword(User $targetUser, string $newPassword, User $actor, Request $request): void
    {
        DB::transaction(function () use ($targetUser, $newPassword, $actor, $request): void {
            $targetUser->password = $newPassword;
            $targetUser->setRememberToken(Str::random(60));
            $targetUser->save();

            DB::table('sessions')->where('user_id', $targetUser->id)->delete();

            $this->auditLogService->record(
                action: 'password_diatur_ulang',
                user: $actor,
                description: "Mengatur ulang kata sandi untuk akun {$targetUser->name} ({$targetUser->username}).",
                auditableType: User::class,
                auditableId: $targetUser->id,
                request: $request,
            );
        });
    }

    /**
     * Perbarui profil sendiri (hanya name, email, phone, dan address jika punya baris member).
     */
    public function updateOwnProfile(User $user, array $validated, Request $request): User
    {
        $user->loadMissing('member');

        $oldValues = [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
        ];
        if ($user->member !== null) {
            $oldValues['address'] = $user->member->address;
        }

        try {
            return DB::transaction(function () use ($user, $validated, $oldValues, $request): User {
                $user->fill([
                    'name' => $validated['name'],
                    'email' => $validated['email'] ?? null,
                    'phone' => $validated['phone'] ?? null,
                ]);
                $user->save();

                if ($user->member !== null && array_key_exists('address', $validated)) {
                    $user->member->address = $validated['address'];
                    $user->member->save();
                }

                $newValues = [
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                ];
                if ($user->member !== null) {
                    $newValues['address'] = $user->member->address;
                }

                [$changedOld, $changedNew] = $this->computeDiff($oldValues, $newValues);

                if (! empty($changedNew)) {
                    $this->auditLogService->record(
                        action: 'profil_diubah',
                        user: $user,
                        description: 'Pengguna memperbarui data profil sendiri.',
                        auditableType: User::class,
                        auditableId: $user->id,
                        oldValues: $changedOld,
                        newValues: $changedNew,
                        request: $request,
                    );
                }

                return $user;
            });
        } catch (QueryException $e) {
            $this->rethrowUniqueViolationAsValidation($e);
            throw $e;
        }
    }

    /**
     * Perbarui foto profil sendiri (HANYA jika user sudah memiliki baris Member).
     */
    public function updateOwnPhoto(User $user, UploadedFile $photoFile, Request $request): Member
    {
        $user->loadMissing('member');
        $member = $user->member;

        if ($member === null) {
            throw ValidationException::withMessages([
                'photo' => ['Profil keanggotaan belum lengkap, hubungi pengurus untuk memperbarui foto profil.'],
            ]);
        }

        $oldPhotoPath = $member->photo_path;
        $newPhotoPath = $this->profilePhotoService->storeProcessedPhoto($photoFile, 'photo');

        try {
            DB::transaction(function () use ($user, $member, $newPhotoPath, $oldPhotoPath, $request): void {
                $member->photo_path = $newPhotoPath;
                $member->save();

                $this->auditLogService->record(
                    action: 'foto_diubah',
                    user: $user,
                    description: 'Pengguna memperbarui foto profil sendiri.',
                    auditableType: User::class,
                    auditableId: $user->id,
                    oldValues: ['photo_path' => $oldPhotoPath],
                    newValues: ['photo_path' => $newPhotoPath],
                    request: $request,
                );
            });
        } catch (\Throwable $e) {
            $this->profilePhotoService->deletePhoto($newPhotoPath);
            throw $e;
        }

        // Hapus file lama setelah commit DB berhasil
        if ($oldPhotoPath !== null && $oldPhotoPath !== $newPhotoPath) {
            $this->profilePhotoService->deletePhoto($oldPhotoPath);
        }

        return $member;
    }

    /**
     * Perbarui kata sandi sendiri: ganti password, ganti remember_token, regenerate session, catat audit.
     */
    public function updateOwnPassword(User $user, string $newPassword, Request $request): void
    {
        DB::transaction(function () use ($user, $newPassword, $request): void {
            $user->password = $newPassword;
            $user->setRememberToken(Str::random(60));
            $user->save();

            $this->auditLogService->record(
                action: 'password_diubah',
                user: $user,
                description: 'Pengguna mengubah kata sandi akun sendiri.',
                auditableType: User::class,
                auditableId: $user->id,
                request: $request,
            );
        });

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }
        Auth::login($user);
    }

    /**
     * Ekstrak snapshot nilai non-rahasia untuk pencatatan audit log.
     */
    private function extractSafeAuditSnapshot(User $user): array
    {
        $member = $user->member;

        return [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role?->value,
            'is_active' => (bool) $user->is_active,
            'nia' => $member?->nia,
            'gender' => $member?->gender?->value,
            'organization' => $member?->organization?->value,
            'position' => $member?->position,
            'address' => $member?->address,
            'join_date' => $member?->join_date?->format('Y-m-d'),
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

    /**
     * Tangkap pelanggaran constraint unik PostgreSQL (SQLSTATE 23505) akibat race condition
     * dan kembalikan sebagai ValidationException yang ramah.
     */
    private function rethrowUniqueViolationAsValidation(QueryException $e): void
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        if ($sqlState !== '23505') {
            return;
        }

        $message = strtolower($e->getMessage());

        if (str_contains($message, 'username')) {
            throw ValidationException::withMessages([
                'username' => ['Username sudah digunakan (termasuk oleh akun yang pernah dihapus).'],
            ]);
        }

        if (str_contains($message, 'email')) {
            throw ValidationException::withMessages([
                'email' => ['Alamat email sudah digunakan oleh akun lain.'],
            ]);
        }

        if (str_contains($message, 'nia')) {
            throw ValidationException::withMessages([
                'nia' => ['Nomor Induk Anggota (NIA) sudah terdaftar pada kader lain.'],
            ]);
        }

        throw ValidationException::withMessages([
            'username' => ['Data unik yang dimasukkan sudah terdaftar di sistem.'],
        ]);
    }
}
