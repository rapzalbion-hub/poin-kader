<?php

namespace App\Http\Controllers\Pengurus;

use App\Enums\ActivityStatus;
use App\Enums\ParticipationRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\ApproveAttendanceRequest;
use App\Http\Requests\Attendance\FilterAttendanceRequest;
use App\Http\Requests\Attendance\RejectAttendanceRequest;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\User;
use App\Services\ActivityService;
use App\Services\AttendanceService;
use App\Services\PointService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    private const ROUTE_PREFIX = 'pengurus.attendances';

    public function __construct(
        private readonly AttendanceService $attendanceService,
        private readonly PointService $pointService,
        private readonly ActivityService $activityService,
    ) {}

    public function index(FilterAttendanceRequest $request): View
    {
        Gate::authorize('viewAny', Attendance::class);

        $statusFilter = $request->has('status')
            ? (string) $request->input('status', 'all')
            : 'pending';

        if ($statusFilter === '') {
            $statusFilter = 'all';
        }

        $filters = [
            'status' => $statusFilter,
            'activity_id' => (string) $request->input('activity_id', ''),
            'organization' => (string) $request->input('organization', ''),
            'date_from' => (string) $request->input('date_from', ''),
            'date_to' => (string) $request->input('date_to', ''),
            'q' => (string) $request->input('q', ''),
        ];

        $attendances = $this->attendanceService->paginateForVerification($filters, 15);
        $rulesMap = $this->pointService->activeRulesMap();

        $activities = Activity::query()
            ->where('status', '!=', ActivityStatus::Draft->value)
            ->orderByDesc('activity_date')
            ->limit(100)
            ->get(['id', 'title', 'activity_date']);

        return view('attendances.index', [
            'attendances' => $attendances,
            'rulesMap' => $rulesMap,
            'activities' => $activities,
            'filters' => $filters,
            'routePrefix' => self::ROUTE_PREFIX,
        ]);
    }

    public function show(Attendance $attendance): View
    {
        Gate::authorize('view', $attendance);

        $attendance->loadMissing([
            'member.user',
            'activity.category',
            'qrSession',
            'verifier',
            'earnTransaction',
        ]);

        $rulesMap = $this->pointService->activeRulesMap();
        $periodWarning = $attendance->activity !== null
            ? $this->activityService->getPeriodCoverageWarning($attendance->activity)
            : null;

        return view('attendances.show', [
            'attendance' => $attendance,
            'rulesMap' => $rulesMap,
            'periodWarning' => $periodWarning,
            'routePrefix' => self::ROUTE_PREFIX,
        ]);
    }

    public function approve(ApproveAttendanceRequest $request, Attendance $attendance): RedirectResponse
    {
        Gate::authorize('approve', $attendance);

        /** @var User $verifier */
        $verifier = $request->user();
        $role = ParticipationRole::from((string) $request->validated('participation_role'));

        $result = $this->attendanceService->approve($attendance, $role, $verifier, $request);
        $flashKey = $result['processed'] ? 'success' : 'info';

        return back()->with($flashKey, $result['message']);
    }

    public function reject(RejectAttendanceRequest $request, Attendance $attendance): RedirectResponse
    {
        Gate::authorize('reject', $attendance);

        /** @var User $verifier */
        $verifier = $request->user();

        $result = $this->attendanceService->reject(
            attendance: $attendance,
            reason: (string) $request->validated('rejection_reason'),
            verifier: $verifier,
            request: $request,
        );
        $flashKey = $result['processed'] ? 'success' : 'info';

        return back()->with($flashKey, $result['message']);
    }

    public function reopen(Request $request, Attendance $attendance): RedirectResponse
    {
        Gate::authorize('reopen', $attendance);

        /** @var User $verifier */
        $verifier = $request->user();

        $result = $this->attendanceService->reopen($attendance, $verifier, $request);
        $flashKey = $result['processed'] ? 'success' : 'info';

        return back()->with($flashKey, $result['message']);
    }
}
