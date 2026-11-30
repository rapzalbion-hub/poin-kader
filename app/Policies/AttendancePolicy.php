<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Attendance $attendance): bool
    {
        if ($user->isStaff()) {
            return true;
        }

        return $attendance->member?->user_id === $user->id;
    }

    /**
     * Anggota dan Pengurus dapat melakukan presensi (scan QR / kode manual).
     * Admin Utama tidak memiliki profil keanggotaan.
     */
    public function scan(User $user): bool
    {
        return $user->isAnggota() || $user->isPengurus();
    }

    public function viewOwn(User $user): bool
    {
        return $user->isAnggota() || $user->isPengurus();
    }

    public function approve(User $user, Attendance $attendance): bool
    {
        if (! $user->isStaff()) {
            return false;
        }

        // Verifikator tidak boleh menyetujui presensi miliknya sendiri
        return $attendance->member?->user_id !== $user->id;
    }

    public function reject(User $user, Attendance $attendance): bool
    {
        if (! $user->isStaff()) {
            return false;
        }

        return $attendance->member?->user_id !== $user->id;
    }

    public function reopen(User $user, Attendance $attendance): bool
    {
        if (! $user->isStaff()) {
            return false;
        }

        return $attendance->member?->user_id !== $user->id;
    }
}
