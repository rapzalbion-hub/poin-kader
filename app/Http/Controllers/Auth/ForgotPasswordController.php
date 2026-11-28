<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    private const GENERIC_RESET_LINK_MESSAGE = 'Jika alamat email terdaftar pada akun aktif, tautan pengaturan ulang kata sandi telah dikirim.';

    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function showLinkRequestForm(): View
    {
        return view('auth.forgot-password', [
            'mailerReady' => $this->authService->isPasswordResetMailerReady(),
        ]);
    }

    public function sendResetLinkEmail(ForgotPasswordRequest $request): RedirectResponse
    {
        if (! $this->authService->isPasswordResetMailerReady()) {
            return back()->withErrors([
                'email' => 'Layanan pengiriman email belum dikonfigurasi. Silakan hubungi Admin Utama atau Pengurus untuk mengatur ulang kata sandi Anda.',
            ]);
        }

        $email = strtolower(trim((string) $request->validated('email')));

        $user = User::query()
            ->active()
            ->whereNotNull('email')
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if ($user !== null && $user->email !== null) {
            Password::broker()->sendResetLink(['email' => $user->email]);
        }

        return back()->with('status', self::GENERIC_RESET_LINK_MESSAGE);
    }
}
