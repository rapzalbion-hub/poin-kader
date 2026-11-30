<?php

namespace App\Http\Controllers\Pengurus;

use App\Enums\ActivityStatus;
use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\OpenQrSessionRequest;
use App\Models\Activity;
use App\Models\QrAttendanceSession;
use App\Models\User;
use App\Services\QRCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class QrSessionController extends Controller
{
    private const ROUTE_PREFIX = 'pengurus.qr-sessions';

    private const ATTENDANCE_ROUTE_PREFIX = 'pengurus.attendances';

    public function __construct(
        private readonly QRCodeService $qrCodeService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', QrAttendanceSession::class);

        $today = now()->toDateString();

        $todayActivities = Activity::query()
            ->with([
                'category',
                'qrSessions' => fn ($q) => $q->open()->latest('opens_at'),
            ])
            ->whereDate('activity_date', $today)
            ->whereIn('status', [
                ActivityStatus::Published->value,
                ActivityStatus::Ongoing->value,
            ])
            ->orderBy('start_time')
            ->get();

        $sessions = QrAttendanceSession::query()
            ->with(['activity.category', 'creator'])
            ->orderByDesc('opens_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('qr-sessions.index', [
            'todayActivities' => $todayActivities,
            'sessions' => $sessions,
            'defaultDuration' => $this->qrCodeService->defaultDurationMinutes(),
            'selectedActivityId' => (int) $request->query('activity_id', 0),
            'routePrefix' => self::ROUTE_PREFIX,
            'attendanceRoutePrefix' => self::ATTENDANCE_ROUTE_PREFIX,
        ]);
    }

    public function store(OpenQrSessionRequest $request): RedirectResponse
    {
        Gate::authorize('create', QrAttendanceSession::class);

        /** @var User $actor */
        $actor = $request->user();

        $session = $this->qrCodeService->openSession(
            activityId: (int) $request->validated('activity_id'),
            durationMinutes: (int) $request->validated('duration_minutes'),
            actor: $actor,
            request: $request,
        );

        return redirect()
            ->route(self::ROUTE_PREFIX.'.show', $session)
            ->with('success', 'Sesi QR presensi berhasil dibuka.');
    }

    public function show(QrAttendanceSession $qr_session): Response
    {
        Gate::authorize('view', $qr_session);

        $qr_session->loadMissing(['activity.category', 'creator']);
        $displayPayload = $this->qrCodeService->buildDisplayPayload($qr_session);

        $countsRow = DB::selectOne(
            'SELECT
                COUNT(*) FILTER (WHERE status = ?) AS pending_count,
                COUNT(*) FILTER (WHERE status = ?) AS approved_count,
                COUNT(*) FILTER (WHERE status = ?) AS rejected_count
            FROM attendances
            WHERE activity_id = ?',
            [
                AttendanceStatus::Pending->value,
                AttendanceStatus::Approved->value,
                AttendanceStatus::Rejected->value,
                $qr_session->activity_id,
            ]
        );

        $attendanceCounts = [
            'pending' => (int) ($countsRow->pending_count ?? 0),
            'approved' => (int) ($countsRow->approved_count ?? 0),
            'rejected' => (int) ($countsRow->rejected_count ?? 0),
        ];

        return response()
            ->view('qr-sessions.show', [
                'session' => $qr_session,
                'displayPayload' => $displayPayload,
                'attendanceCounts' => $attendanceCounts,
                'routePrefix' => self::ROUTE_PREFIX,
                'attendanceRoutePrefix' => self::ATTENDANCE_ROUTE_PREFIX,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    public function close(Request $request, QrAttendanceSession $qr_session): RedirectResponse
    {
        Gate::authorize('close', $qr_session);

        /** @var User $actor */
        $actor = $request->user();

        $this->qrCodeService->closeSession($qr_session, $actor, $request);

        return back()->with('success', 'Sesi QR presensi telah ditutup.');
    }
}
