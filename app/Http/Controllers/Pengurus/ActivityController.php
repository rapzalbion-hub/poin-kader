<?php

namespace App\Http\Controllers\Pengurus;

use App\Enums\ActivityStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Activity\FilterActivityRequest;
use App\Http\Requests\Activity\StoreActivityRequest;
use App\Http\Requests\Activity\TransitionActivityStatusRequest;
use App\Http\Requests\Activity\UpdateActivityRequest;
use App\Models\Activity;
use App\Models\ActivityCategory;
use App\Models\User;
use App\Services\ActivityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ActivityController extends Controller
{
    private const ROUTE_PREFIX = 'pengurus.activities';

    public function __construct(
        private readonly ActivityService $activityService,
    ) {}

    public function index(FilterActivityRequest $request): View
    {
        Gate::authorize('viewAny', Activity::class);

        $filters = [
            'q' => (string) $request->input('q', ''),
            'category_id' => (string) $request->input('category_id', ''),
            'status' => (string) $request->input('status', ''),
            'target_organization' => (string) $request->input('target_organization', ''),
            'date_from' => (string) $request->input('date_from', ''),
            'date_to' => (string) $request->input('date_to', ''),
        ];

        $activities = $this->activityService->paginateForStaff($filters, 12);
        $categories = ActivityCategory::query()->ordered()->get();

        return view('activities.index', [
            'activities' => $activities,
            'categories' => $categories,
            'filters' => $filters,
            'routePrefix' => self::ROUTE_PREFIX,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Activity::class);

        $categories = ActivityCategory::query()->active()->ordered()->get();

        return view('activities.create', [
            'categories' => $categories,
            'routePrefix' => self::ROUTE_PREFIX,
        ]);
    }

    public function store(StoreActivityRequest $request): RedirectResponse
    {
        Gate::authorize('create', Activity::class);

        /** @var User $actor */
        $actor = $request->user();

        $activity = $this->activityService->createActivity(
            validated: $request->validated(),
            posterFile: $request->file('poster'),
            actor: $actor,
            request: $request,
        );

        $msg = $activity->status === ActivityStatus::Published
            ? "Kegiatan '{$activity->title}' berhasil disimpan dan dipublikasikan."
            : "Kegiatan '{$activity->title}' berhasil disimpan sebagai draft.";

        return redirect()
            ->route(self::ROUTE_PREFIX.'.show', $activity)
            ->with('success', $msg);
    }

    public function show(Activity $activity): View
    {
        Gate::authorize('view', $activity);

        $countsRow = \Illuminate\Support\Facades\DB::selectOne(
            'SELECT
                COUNT(*) AS total_count,
                COUNT(*) FILTER (WHERE status = ?) AS pending_count,
                COUNT(*) FILTER (WHERE status = ?) AS approved_count,
                COUNT(*) FILTER (WHERE status = ?) AS rejected_count
            FROM attendances
            WHERE activity_id = ?',
            [
                \App\Enums\AttendanceStatus::Pending->value,
                \App\Enums\AttendanceStatus::Approved->value,
                \App\Enums\AttendanceStatus::Rejected->value,
                $activity->id,
            ]
        );

        $attendancesCount = (int) ($countsRow->total_count ?? 0);
        $attendanceCounts = [
            'pending' => (int) ($countsRow->pending_count ?? 0),
            'approved' => (int) ($countsRow->approved_count ?? 0),
            'rejected' => (int) ($countsRow->rejected_count ?? 0),
        ];
        $seatsTaken = $attendanceCounts['pending'] + $attendanceCounts['approved'];

        $openQrSession = $activity->qrSessions()->open()->latest('opens_at')->first();
        $hasHistory = $attendancesCount > 0
            || $openQrSession !== null
            || $activity->pointTransactions()->exists()
            || $activity->qrSessions()->exists();
        $periodWarning = $this->activityService->getPeriodCoverageWarning($activity);

        return view('activities.show', [
            'activity' => $activity,
            'attendancesCount' => $attendancesCount,
            'attendanceCounts' => $attendanceCounts,
            'seatsTaken' => $seatsTaken,
            'openQrSession' => $openQrSession,
            'hasHistory' => $hasHistory,
            'periodWarning' => $periodWarning,
            'routePrefix' => self::ROUTE_PREFIX,
        ]);
    }

    public function edit(Activity $activity): View
    {
        Gate::authorize('update', $activity);

        $categories = ActivityCategory::query()
            ->where('is_active', true)
            ->orWhere('id', $activity->activity_category_id)
            ->ordered()
            ->get();

        $hasHistory = $activity->hasHistory();
        $seatsTaken = $hasHistory ? $activity->seatsTaken() : 0;

        return view('activities.edit', [
            'activity' => $activity,
            'categories' => $categories,
            'hasHistory' => $hasHistory,
            'seatsTaken' => $seatsTaken,
            'routePrefix' => self::ROUTE_PREFIX,
        ]);
    }

    public function update(UpdateActivityRequest $request, Activity $activity): RedirectResponse
    {
        Gate::authorize('update', $activity);

        /** @var User $actor */
        $actor = $request->user();

        $this->activityService->updateActivity(
            activity: $activity,
            validated: $request->validated(),
            posterFile: $request->file('poster'),
            removePoster: $request->boolean('remove_poster'),
            actor: $actor,
            request: $request,
        );

        return redirect()
            ->route(self::ROUTE_PREFIX.'.show', $activity)
            ->with('success', "Kegiatan '{$activity->title}' berhasil diperbarui.");
    }

    public function destroy(Request $request, Activity $activity): RedirectResponse
    {
        Gate::authorize('delete', $activity);

        /** @var User $actor */
        $actor = $request->user();
        $title = $activity->title;

        $this->activityService->deleteActivity($activity, $actor, $request);

        return redirect()
            ->route(self::ROUTE_PREFIX.'.index')
            ->with('success', "Kegiatan draft '{$title}' berhasil dihapus.");
    }

    public function transitionStatus(TransitionActivityStatusRequest $request, Activity $activity): RedirectResponse
    {
        Gate::authorize('transition', $activity);

        /** @var User $actor */
        $actor = $request->user();
        $targetStatus = ActivityStatus::from((string) $request->validated('to'));

        $updated = $this->activityService->transitionStatus(
            activity: $activity,
            targetStatus: $targetStatus,
            actor: $actor,
            request: $request,
        );

        return redirect()
            ->route(self::ROUTE_PREFIX.'.show', $updated)
            ->with('success', "Status kegiatan '{$updated->title}' berhasil diubah menjadi {$updated->status->label()}.");
    }
}
