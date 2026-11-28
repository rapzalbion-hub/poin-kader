<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor, UserRole $targetRole): bool
    {
        return match ($targetRole) {
            UserRole::Pengurus => $actor->isAdmin(),
            UserRole::Anggota => $actor->isStaff(),
            default => false,
        };
    }

    public function view(User $actor, User $target): bool
    {
        if ($target->isPengurus()) {
            return $actor->isAdmin();
        }

        if ($target->isAnggota()) {
            return $actor->isStaff();
        }

        return $actor->id === $target->id;
    }

    public function create(User $actor, UserRole $targetRole): bool
    {
        return match ($targetRole) {
            UserRole::Pengurus => $actor->isAdmin(),
            UserRole::Anggota => $actor->isStaff(),
            default => false,
        };
    }

    public function update(User $actor, User $target): bool
    {
        if ($target->isPengurus()) {
            return $actor->isAdmin();
        }

        if ($target->isAnggota()) {
            return $actor->isStaff();
        }

        return false;
    }

    public function toggleStatus(User $actor, User $target): bool
    {
        // Tidak boleh menonaktifkan akun sendiri
        if ($actor->id === $target->id) {
            return false;
        }

        // Akun Admin Utama tidak boleh dinonaktifkan lewat manajemen pengurus/anggota
        if ($target->isAdmin()) {
            return false;
        }

        if ($target->isPengurus()) {
            return $actor->isAdmin();
        }

        if ($target->isAnggota()) {
            return $actor->isStaff();
        }

        return false;
    }

    public function resetPassword(User $actor, User $target): bool
    {
        if ($actor->id === $target->id) {
            return false;
        }

        if ($target->isPengurus()) {
            return $actor->isAdmin();
        }

        if ($target->isAnggota()) {
            return $actor->isStaff();
        }

        return false;
    }
}
