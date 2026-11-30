<?php

namespace App\Http\Controllers\Pengurus;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetAccountPasswordRequest;
use App\Http\Requests\Member\StoreMemberRequest;
use App\Http\Requests\Member\UpdateMemberRequest;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MemberController extends Controller
{
    private const ROUTE_PREFIX = 'pengurus.members';

    public function __construct(
        private readonly UserManagementService $userManagementService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', [User::class, UserRole::Anggota]);

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'organization' => strtoupper(trim((string) $request->query('organization', ''))),
            'status' => strtolower(trim((string) $request->query('status', ''))),
        ];

        $membersList = $this->userManagementService->paginateMembers($filters, 12);

        return view('members.index', [
            'membersList' => $membersList,
            'filters' => $filters,
            'routePrefix' => self::ROUTE_PREFIX,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', [User::class, UserRole::Anggota]);

        return view('members.create', [
            'routePrefix' => self::ROUTE_PREFIX,
        ]);
    }

    public function store(StoreMemberRequest $request): RedirectResponse
    {
        Gate::authorize('create', [User::class, UserRole::Anggota]);

        /** @var User $actor */
        $actor = $request->user();

        $memberUser = $this->userManagementService->createAccountWithMember(
            role: UserRole::Anggota,
            validated: $request->validated(),
            photoFile: $request->file('photo'),
            actor: $actor,
            request: $request,
        );

        return redirect()
            ->route(self::ROUTE_PREFIX.'.show', $memberUser)
            ->with('success', "Akun anggota {$memberUser->name} berhasil ditambahkan.");
    }

    public function show(User $member): View
    {
        Gate::authorize('view', $member);

        $activitySummary = $this->userManagementService->getAccountActivitySummary($member);

        return view('members.show', [
            'memberUser' => $member,
            'activitySummary' => $activitySummary,
            'routePrefix' => self::ROUTE_PREFIX,
        ]);
    }

    public function edit(User $member): View
    {
        Gate::authorize('update', $member);

        return view('members.edit', [
            'memberUser' => $member,
            'routePrefix' => self::ROUTE_PREFIX,
        ]);
    }

    public function update(UpdateMemberRequest $request, User $member): RedirectResponse
    {
        Gate::authorize('update', $member);

        /** @var User $actor */
        $actor = $request->user();

        $this->userManagementService->updateAccountWithMember(
            targetUser: $member,
            validated: $request->validated(),
            photoFile: $request->file('photo'),
            actor: $actor,
            request: $request,
        );

        return redirect()
            ->route(self::ROUTE_PREFIX.'.show', $member)
            ->with('success', "Data anggota {$member->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, User $member): RedirectResponse
    {
        Gate::authorize('toggleStatus', $member);

        /** @var User $actor */
        $actor = $request->user();

        $updated = $this->userManagementService->toggleStatus($member, $actor, $request);
        $statusLabel = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun anggota {$updated->name} berhasil {$statusLabel}.");
    }

    public function resetPassword(ResetAccountPasswordRequest $request, User $member): RedirectResponse
    {
        Gate::authorize('resetPassword', $member);

        /** @var User $actor */
        $actor = $request->user();

        $this->userManagementService->resetOtherAccountPassword(
            targetUser: $member,
            newPassword: (string) $request->validated('password'),
            actor: $actor,
            request: $request,
        );

        return back()->with('success', "Kata sandi untuk anggota {$member->name} berhasil diatur ulang.");
    }
}
