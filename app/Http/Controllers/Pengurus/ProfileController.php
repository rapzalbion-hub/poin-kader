<?php

namespace App\Http\Controllers\Pengurus;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Http\Requests\Profile\UpdateProfilePhotoRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    private const ROUTE_PREFIX = 'pengurus.profile';

    public function __construct(
        private readonly UserManagementService $userManagementService,
    ) {}

    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('member');

        return view('profile.show', [
            'user' => $user,
            'member' => $user->member,
            'routePrefix' => self::ROUTE_PREFIX,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->userManagementService->updateOwnProfile(
            user: $user,
            validated: $request->safe()->only(['name', 'email', 'phone', 'address']),
            request: $request,
        );

        return redirect()
            ->route(self::ROUTE_PREFIX.'.show')
            ->with('success', 'Profil Anda berhasil diperbarui.');
    }

    public function updatePhoto(UpdateProfilePhotoRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->userManagementService->updateOwnPhoto(
            user: $user,
            photoFile: $request->file('photo'),
            request: $request,
        );

        return redirect()
            ->route(self::ROUTE_PREFIX.'.show')
            ->with('success', 'Foto profil Anda berhasil diperbarui.');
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
