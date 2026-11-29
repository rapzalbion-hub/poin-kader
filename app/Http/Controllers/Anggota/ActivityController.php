<?php

namespace App\Http\Controllers\Anggota;

use App\Http\Controllers\Controller;
use App\Http\Requests\Activity\FilterMemberActivityRequest;
use App\Models\Activity;
use App\Models\ActivityCategory;
use App\Models\User;
use App\Services\ActivityService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function __construct(
        private readonly ActivityService $activityService,
    ) {}

    public function index(FilterMemberActivityRequest $request): View
    {
        Gate::authorize('viewAny', Activity::class);

        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('member');
        $memberOrganization = $user->member?->organization;

        $tab = $request->input('tab') === 'history' ? 'history' : 'upcoming';

        $filters = [
            'tab' => $tab,
            'q' => (string) $request->input('q', ''),
            'category_id' => (string) $request->input('category_id', ''),
        ];

        $activities = $this->activityService->paginateForMember($memberOrganization, $filters, 12);
        $categories = ActivityCategory::query()->active()->ordered()->get();

        return view('anggota.activities.index', [
            'activities' => $activities,
            'categories' => $categories,
            'filters' => $filters,
            'tab' => $tab,
            'memberOrganization' => $memberOrganization,
        ]);
    }

    public function show(Activity $member_activity): View
    {
        Gate::authorize('view', $member_activity);

        return view('anggota.activities.show', [
            'activity' => $member_activity,
        ]);
    }
}
