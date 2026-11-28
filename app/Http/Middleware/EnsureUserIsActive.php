<?php

namespace App\Http\Middleware;

use App\Services\AuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && (! $user->is_active || $user->trashed())) {
            $this->authService->logout(
                request: $request,
                description: 'Sesi dihentikan otomatis karena akun dinonaktifkan.',
            );

            return redirect()
                ->route('login')
                ->withErrors([
                    'identity' => AuthService::GENERIC_FAILED_MESSAGE,
                ]);
        }

        return $next($request);
    }
}
