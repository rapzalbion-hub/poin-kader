<?php

namespace App\Http\Controllers\Anggota;

use App\Enums\ActivityStatus;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $member = $user->member;

        $totalPoints = 0;
        $recentAttendances = collect();
        $badges = collect();

        if ($member !== null) {
            $totalPoints = $member->totalPoints();

            $recentAttendances = $member->attendances()
                ->with('activity')
                ->latest('scanned_at')
                ->limit(5)
                ->get();

            $badges = $member->badges()
                ->orderByPivot('awarded_at', 'desc')
                ->limit(6)
                ->get();
        }

        $upcomingQuery = Activity::query()
            ->with('category')
            ->whereIn('status', [
                ActivityStatus::Published->value,
                ActivityStatus::Ongoing->value,
            ])
            ->upcoming();

        if ($member?->organization !== null) {
            $upcomingQuery->forOrganization($member->organization);
        }

        $upcomingActivities = $upcomingQuery->limit(5)->get();

        return view('anggota.dashboard', [
            'user' => $user,
            'member' => $member,
            'totalPoints' => $totalPoints,
            'upcomingActivities' => $upcomingActivities,
            'recentAttendances' => $recentAttendances,
            'badges' => $badges,
        ]);
    }
}
