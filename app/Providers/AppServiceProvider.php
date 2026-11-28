<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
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

        // Gate dasar berdasarkan role
        Gate::define('admin', fn (User $user): bool => $user->isAdmin());
        Gate::define('pengurus', fn (User $user): bool => $user->isPengurus());
        Gate::define('anggota', fn (User $user): bool => $user->isAnggota());
        Gate::define('staff', fn (User $user): bool => $user->isStaff());
    }
}