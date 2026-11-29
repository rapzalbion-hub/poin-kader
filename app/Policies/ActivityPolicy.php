<?php

namespace App\Policies;

use App\Enums\ActivityStatus;
use App\Enums\TargetOrganization;
use App\Models\Activity;
use App\Models\User;

class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff() || $user->isAnggota();
    }

    public function view(User $user, Activity $activity): bool
    {
        if ($user->isStaff()) {
            return true;
        }

        if (! $user->isAnggota()) {
            return false;
        }

        if ($activity->status === ActivityStatus::Draft || $activity->status === null) {
            return false;
        }

        $memberOrg = $user->member?->organization;
        if ($memberOrg === null) {
            return $activity->target_organization === TargetOrganization::Gabungan;
        }

        return $activity->target_organization?->includes($memberOrg) ?? false;
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Activity $activity): bool
    {
        if (! $user->isStaff()) {
            return false;
        }

        return $activity->status?->isEditable() ?? false;
    }

    public function delete(User $user, Activity $activity): bool
    {
        if (! $user->isStaff()) {
            return false;
        }

        return $activity->status === ActivityStatus::Draft;
    }

    public function transition(User $user, Activity $activity): bool
    {
        if (! $user->isStaff()) {
            return false;
        }

        return ! ($activity->status?->isFinal() ?? true);
    }
}
