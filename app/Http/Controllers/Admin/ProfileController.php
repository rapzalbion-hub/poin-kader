<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    private const ROUTE_PREFIX = 'admin.profile';

    public function __construct(
        private readonly UserManagementService $userManagementService,
    ) {}

    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('profile.show', [
            'user' => $user,
            'member' => null,
            'routePrefix' => self::ROUTE_PREFIX,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->userManagementService->updateOwnProfile(
            user: $user,
            validated: $request->safe()->only(['name', 'email', 'phone']),
            request: $request,
        );

        return redirect()
            ->route(self::ROUTE_PREFIX.'.show')
            ->with('success', 'Profil Anda berhasil diperbarui.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->userManagementService->updateOwnPassword(
            user: $user,
            newPassword: (string) $request->validated('password'),
            request: $request,
        );

        return redirect()
            ->route(self::ROUTE_PREFIX.'.show')
            ->with('success', 'Kata sandi Anda berhasil diperbarui.');
    }
}
