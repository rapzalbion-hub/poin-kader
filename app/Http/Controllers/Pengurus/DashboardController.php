<?php

namespace App\Http\Controllers\Pengurus;

use App\Enums\ActivityStatus;
use App\Enums\AttendanceStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(\Illuminate\Http\Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $user->loadMissing('member');

        // Gabungkan 3 hitungan utama dalam 1 query (tanpa membaca audit_logs)
        $statsRow = DB::selectOne(
            'SELECT
                (SELECT COUNT(*) FROM members m INNER JOIN users u ON u.id = m.user_id
                    WHERE m.deleted_at IS NULL AND u.deleted_at IS NULL AND u.role = ?) AS total_members,
                (SELECT COUNT(*) FROM activities a
                    WHERE a.deleted_at IS NULL) AS total_activities,
                (SELECT COUNT(*) FROM attendances att
                    WHERE att.status = ?) AS pending_attendances',
            [
                UserRole::Anggota->value,
                AttendanceStatus::Pending->value,
            ]
        );

        $stats = [
            'total_members' => (int) ($statsRow->total_members ?? 0),
            'total_activities' => (int) ($statsRow->total_activities ?? 0),
            'pending_attendances' => (int) ($statsRow->pending_attendances ?? 0),
        ];

        $upcomingActivities = Activity::query()
            ->with('category')
            ->whereIn('status', [
                ActivityStatus::Published->value,
                ActivityStatus::Ongoing->value,
            ])
            ->upcoming()
            ->limit(5)
            ->get();

        $pendingAttendancesList = \App\Models\Attendance::query()
            ->with(['member.user', 'activity'])
            ->where('status', AttendanceStatus::Pending->value)
            ->latest('scanned_at')
            ->limit(5)
            ->get();

        $lastOwnAttendance = null;
        if ($user->member !== null) {
            $lastOwnAttendance = $user->member->attendances()
                ->with(['activity', 'earnTransaction'])
                ->latest('scanned_at')
                ->first();
        }

        return view('pengurus.dashboard', [
            'stats' => $stats,
            'upcomingActivities' => $upcomingActivities,
            'pendingAttendancesList' => $pendingAttendancesList,
            'lastOwnAttendance' => $lastOwnAttendance,
        ]);
    }
}
