<?php

namespace App\Policies;

use App\Models\QrAttendanceSession;
use App\Models\User;

class QrAttendanceSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, QrAttendanceSession $session): bool
    {
        return $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function close(User $user, QrAttendanceSession $session): bool
    {
        return $user->isStaff();
    }
}
