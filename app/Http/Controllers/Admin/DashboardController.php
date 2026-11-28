<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityStatus;
use App\Enums\AttendanceStatus;
use App\Enums\Organization;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // Gabungkan 6 hitungan utama dalam 1 query ke database (dengan filter deleted_at IS NULL eksplisit)
        $statsRow = DB::selectOne(
            'SELECT
                (SELECT COUNT(*) FROM members m INNER JOIN users u ON u.id = m.user_id
                    WHERE m.deleted_at IS NULL AND u.deleted_at IS NULL AND u.role = ? AND m.organization = ?) AS total_ipnu,
                (SELECT COUNT(*) FROM members m INNER JOIN users u ON u.id = m.user_id
                    WHERE m.deleted_at IS NULL AND u.deleted_at IS NULL AND u.role = ? AND m.organization = ?) AS total_ippnu,
                (SELECT COUNT(*) FROM users u
                    WHERE u.deleted_at IS NULL AND u.role = ?) AS total_pengurus,
                (SELECT COUNT(*) FROM activities a
                    WHERE a.deleted_at IS NULL) AS total_activities,
                (SELECT COUNT(*) FROM attendances att
                    WHERE att.status = ?) AS pending_attendances,
                (SELECT COALESCE(SUM(pt.points), 0) FROM point_transactions pt) AS total_points',
            [
                UserRole::Anggota->value,
                Organization::Ipnu->value,
                UserRole::Anggota->value,
                Organization::Ippnu->value,
                UserRole::Pengurus->value,
                AttendanceStatus::Pending->value,
            ]
        );

        $stats = [
            'total_ipnu' => (int) ($statsRow->total_ipnu ?? 0),
            'total_ippnu' => (int) ($statsRow->total_ippnu ?? 0),
            'total_pengurus' => (int) ($statsRow->total_pengurus ?? 0),
            'total_activities' => (int) ($statsRow->total_activities ?? 0),
            'pending_attendances' => (int) ($statsRow->pending_attendances ?? 0),
            'total_points' => (int) ($statsRow->total_points ?? 0),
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

        $recentAuditLogs = AuditLog::query()
            ->select(['id', 'user_label', 'action', 'description', 'created_at'])
            ->whereNotIn('action', ['login_gagal', 'login_terkunci'])
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'upcomingActivities' => $upcomingActivities,
            'recentAuditLogs' => $recentAuditLogs,
        ]);
    }
}
