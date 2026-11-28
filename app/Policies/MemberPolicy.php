<?php

namespace App\Policies;

use App\Models\Member;
use App\Models\User;

class MemberPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isStaff();
    }

    public function view(User $actor, Member $member): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        if ($actor->isPengurus()) {
            return $member->user?->isAnggota() ?? false;
        }

        return $actor->id === $member->user_id;
    }

    public function create(User $actor): bool
    {
        return $actor->isStaff();
    }

    public function update(User $actor, Member $member): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        if ($actor->isPengurus()) {
            return $member->user?->isAnggota() ?? false;
        }

        return false;
    }
}
