<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePengurusRequest;
use App\Http\Requests\Admin\UpdatePengurusRequest;
use App\Http\Requests\Auth\ResetAccountPasswordRequest;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PengurusController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userManagementService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', [User::class, UserRole::Pengurus]);

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => strtolower(trim((string) $request->query('status', ''))),
        ];

        $pengurusList = $this->userManagementService->paginatePengurus($filters, 12);

        return view('admin.pengurus.index', [
            'pengurusList' => $pengurusList,
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', [User::class, UserRole::Pengurus]);

        return view('admin.pengurus.create');
    }

    public function store(StorePengurusRequest $request): RedirectResponse
    {
        Gate::authorize('create', [User::class, UserRole::Pengurus]);

        /** @var User $actor */
        $actor = $request->user();

        $pengurus = $this->userManagementService->createAccountWithMember(
            role: UserRole::Pengurus,
            validated: $request->validated(),
            photoFile: null,
            actor: $actor,
            request: $request,
        );

        return redirect()
            ->route('admin.pengurus.show', $pengurus)
            ->with('success', "Akun pengurus {$pengurus->name} berhasil ditambahkan.");
    }

    public function show(User $pengurus): View
    {
        Gate::authorize('view', $pengurus);

        $activitySummary = $this->userManagementService->getAccountActivitySummary($pengurus);

        return view('admin.pengurus.show', [
            'pengurus' => $pengurus,
            'activitySummary' => $activitySummary,
        ]);
    }

    public function edit(User $pengurus): View
    {
        Gate::authorize('update', $pengurus);

        return view('admin.pengurus.edit', [
            'pengurus' => $pengurus,
        ]);
    }

    public function update(UpdatePengurusRequest $request, User $pengurus): RedirectResponse
    {
        Gate::authorize('update', $pengurus);

        /** @var User $actor */
        $actor = $request->user();

        $this->userManagementService->updateAccountWithMember(
            targetUser: $pengurus,
            validated: $request->validated(),
            photoFile: null,
            actor: $actor,
            request: $request,
        );

        return redirect()
            ->route('admin.pengurus.show', $pengurus)
            ->with('success', "Data pengurus {$pengurus->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, User $pengurus): RedirectResponse
    {
        Gate::authorize('toggleStatus', $pengurus);

        /** @var User $actor */
        $actor = $request->user();

        $updated = $this->userManagementService->toggleStatus($pengurus, $actor, $request);
        $statusLabel = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun pengurus {$updated->name} berhasil {$statusLabel}.");
    }

    public function resetPassword(ResetAccountPasswordRequest $request, User $pengurus): RedirectResponse
    {
        Gate::authorize('resetPassword', $pengurus);

        /** @var User $actor */
        $actor = $request->user();

        $this->userManagementService->resetOtherAccountPassword(
            targetUser: $pengurus,
            newPassword: (string) $request->validated('password'),
            actor: $actor,
            request: $request,
        );

        return back()->with('success', "Kata sandi untuk pengurus {$pengurus->name} berhasil diatur ulang.");
    }
}
