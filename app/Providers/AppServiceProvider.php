<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;
use App\Policies\MemberPolicy;
use App\Policies\UserPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Pagination bertema Bootstrap 5
        Paginator::useBootstrapFive();

        // Policy
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Member::class, MemberPolicy::class);

        // Gate dasar berdasarkan role
        Gate::define('admin', fn (User $user): bool => $user->isAdmin());
        Gate::define('pengurus', fn (User $user): bool => $user->isPengurus());
        Gate::define('anggota', fn (User $user): bool => $user->isAnggota());
        Gate::define('staff', fn (User $user): bool => $user->isStaff());

        // Scoped Route Binding: {pengurus} hanya me-resolve User dengan role = pengurus (tidak soft-deleted)
        Route::bind('pengurus', function (string $value): User {
            if (! ctype_digit($value)) {
                abort(404);
            }

            return User::query()
                ->ofRole(UserRole::Pengurus)
                ->with('member')
                ->findOrFail((int) $value);
        });

        // Scoped Route Binding: {member} hanya me-resolve User dengan role = anggota (tidak soft-deleted)
        Route::bind('member', function (string $value): User {
            if (! ctype_digit($value)) {
                abort(404);
            }

            return User::query()
                ->ofRole(UserRole::Anggota)
                ->with('member')
                ->findOrFail((int) $value);
        });
    }
}