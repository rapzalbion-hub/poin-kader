<?php

namespace App\Http\Controllers\Pengurus;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\SubmitAttendanceRequest;
use App\Models\Attendance;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ScanAttendanceController extends Controller
{
    private const SCAN_ROUTE_PREFIX = 'pengurus.scan';

    private const HISTORY_ROUTE = 'pengurus.my-attendances.index';

    public function __construct(
        private readonly AttendanceService $attendanceService,
    ) {}

    public function index(Request $request): Response
    {
        Gate::authorize('scan', Attendance::class);

        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('member');

        $rawToken = trim((string) $request->query('t', ''));
        $preview = null;

        if ($rawToken !== '') {
            $preview = $this->attendanceService->previewSessionByToken($rawToken, $user);
        }

        return response()
            ->view('scan.index', [
                'user' => $user,
                'member' => $user->member,
                'rawToken' => $rawToken !== '' && ($preview['valid'] ?? false) ? $rawToken : null,
                'preview' => $preview,
                'scanRoutePrefix' => self::SCAN_ROUTE_PREFIX,
                'historyRoute' => self::HISTORY_ROUTE,
            ])
            ->withHeaders([
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
                'Referrer-Policy' => 'no-referrer',
            ]);
    }

    public function store(SubmitAttendanceRequest $request): RedirectResponse
    {
        Gate::authorize('scan', Attendance::class);

        /** @var User $user */
        $user = $request->user();

        try {
            $result = $this->attendanceService->submit(
                user: $user,
                rawToken: $request->validated('token'),
                rawManualCode: $request->validated('manual_code'),
                request: $request,
            );
        } catch (ValidationException $e) {
            return redirect()
                ->route(self::SCAN_ROUTE_PREFIX.'.index')
                ->withInput($request->except(['token', 'code', 'manual_code', 't']))
                ->withErrors($e->errors());
        }

        $attendance = $result['attendance'];
        $activityTitle = $attendance->activity?->title ?? 'kegiatan';

        if (! $result['created']) {
            return redirect()
                ->route(self::HISTORY_ROUTE)
                ->with('info', "Presensi Anda pada kegiatan '{$activityTitle}' sudah tercatat sebelumnya dengan status: {$attendance->status->label()}.");
        }

        return redirect()
            ->route(self::HISTORY_ROUTE)
            ->with('success', "Presensi untuk kegiatan '{$activityTitle}' berhasil dikirim dan sedang menunggu verifikasi pengurus.");
    }
}
