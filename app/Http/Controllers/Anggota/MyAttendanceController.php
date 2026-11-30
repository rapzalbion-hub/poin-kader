<?php

namespace App\Http\Controllers\Anggota;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\FilterMyAttendanceRequest;
use App\Models\Attendance;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MyAttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService,
    ) {}

    public function index(FilterMyAttendanceRequest $request): View
    {
        Gate::authorize('viewOwn', Attendance::class);

        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('member');

        $filters = [
            'status' => (string) $request->input('status', ''),
        ];

        $attendances = $this->attendanceService->paginateOwnAttendances($user, $filters, 12);

        return view('my-attendances.index', [
            'user' => $user,
            'member' => $user->member,
            'attendances' => $attendances,
            'filters' => $filters,
            'historyRoute' => 'anggota.attendances.index',
            'scanRoute' => 'anggota.scan.index',
        ]);
    }
}
