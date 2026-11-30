<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $user = $this->authService->attemptLogin(
            identity: (string) $request->validated('identity'),
            password: (string) $request->validated('password'),
            remember: $request->boolean('remember'),
            request: $request,
        );

        $fallbackUrl = AuthService::dashboardRouteForRole($user->role);
        $intended = (string) $request->session()->get('url.intended', '');

        if ($this->isValidPresensiIntendedUrl($intended, $request)) {
            return redirect()->intended($fallbackUrl);
        }

        $request->session()->forget('url.intended');

        return redirect()->to($fallbackUrl);
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->authService->logout($request);

        return redirect()->route('login')->with('status', 'Anda telah keluar dari sesi.');
    }

    /**
     * Izinkan redirect intended HANYA bila URL satu host dengan aplikasi
     * dan path-nya diawali /presensi.
     */
    private function isValidPresensiIntendedUrl(string $intended, Request $request): bool
    {
        $intended = trim($intended);
        if ($intended === '') {
            return false;
        }

        $parsed = parse_url($intended);
        if ($parsed === false) {
            return false;
        }

        if (isset($parsed['host'])) {
            $intendedHost = strtolower((string) $parsed['host']);
            $requestHost = strtolower((string) $request->getHost());
            $appUrlHost = strtolower((string) parse_url((string) config('app.url', ''), PHP_URL_HOST));

            if ($intendedHost !== $requestHost && ($appUrlHost === '' || $intendedHost !== $appUrlHost)) {
                return false;
            }
        }

        $path = (string) ($parsed['path'] ?? '');

        return $path === '/presensi' || str_starts_with($path, '/presensi/');
    }
}
