<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Member;
use App\Models\QrAttendanceSession;
use App\Models\User;
use App\Policies\ActivityPolicy;
use App\Policies\AttendancePolicy;
use App\Policies\MemberPolicy;
use App\Policies\QrAttendanceSessionPolicy;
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
        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(QrAttendanceSession::class, QrAttendanceSessionPolicy::class);
        Gate::policy(Attendance::class, AttendancePolicy::class);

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

        // Route Binding {activity} untuk Admin & Pengurus (semua status yang tidak soft-deleted)
        Route::bind('activity', function (string $value): Activity {
            if (! ctype_digit($value)) {
                abort(404);
            }

            return Activity::query()
                ->with(['category', 'creator'])
                ->findOrFail((int) $value);
        });

        // Scoped Route Binding {member_activity} khusus rute Anggota:
        // Hanya kegiatan non-draft yang sasarannya mencakup organisasi anggota (atau GABUNGAN jika belum punya member).
        Route::bind('member_activity', function (string $value): Activity {
            if (! ctype_digit($value)) {
                abort(404);
            }

            /** @var User|null $user */
            $user = request()->user();
            if ($user === null) {
                abort(404);
            }

            $user->loadMissing('member');

            return Activity::query()
                ->visibleToMember($user->member?->organization)
                ->with('category')
                ->findOrFail((int) $value);
        });

        // Route Binding {qr_session} untuk Admin & Pengurus
        Route::bind('qr_session', function (string $value): QrAttendanceSession {
            if (! ctype_digit($value)) {
                abort(404);
            }

            return QrAttendanceSession::query()
                ->with(['activity.category', 'creator'])
                ->findOrFail((int) $value);
        });

        // Route Binding {attendance} untuk Admin & Pengurus
        Route::bind('attendance', function (string $value): Attendance {
            if (! ctype_digit($value)) {
                abort(404);
            }

            return Attendance::query()
                ->with(['member.user', 'activity.category', 'qrSession', 'verifier', 'earnTransaction'])
                ->findOrFail((int) $value);
        });
    }
}