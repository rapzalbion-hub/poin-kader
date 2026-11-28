<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ResetPasswordController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => strtolower(trim((string) $request->query('email', ''))),
            'mailerReady' => $this->authService->isPasswordResetMailerReady(),
        ]);
    }

    public function reset(ResetPasswordRequest $request): RedirectResponse
    {
        if (! $this->authService->isPasswordResetMailerReady()) {
            return back()->withErrors([
                'email' => 'Layanan pengiriman email belum dikonfigurasi. Silakan hubungi Admin Utama atau Pengurus.',
            ]);
        }

        $credentials = [
            'email' => strtolower(trim((string) $request->validated('email'))),
            'password' => (string) $request->validated('password'),
            'password_confirmation' => (string) $request->input('password_confirmation'),
            'token' => (string) $request->validated('token'),
        ];

        $targetUser = User::query()
            ->whereNotNull('email')
            ->whereRaw('LOWER(email) = ?', [$credentials['email']])
            ->first();

        if ($targetUser === null || ! $targetUser->is_active) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Tautan pengaturan ulang kata sandi tidak valid atau sudah kedaluwarsa.']);
        }

        // Gunakan nilai email tepat seperti di DB untuk broker Laravel
        $credentials['email'] = (string) $targetUser->email;

        $status = Password::broker()->reset(
            $credentials,
            function (User $user, string $password) use ($request): void {
                $user->password = $password;
                $user->setRememberToken(Str::random(60));
                $user->save();

                // Akhiri sesi lain di tabel sessions jika ada
                DB::table('sessions')->where('user_id', $user->id)->delete();

                $this->auditLogService->recordPasswordReset($user, $request);
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('status', 'Kata sandi Anda berhasil diperbarui. Silakan masuk dengan kata sandi baru.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => 'Tautan pengaturan ulang kata sandi tidak valid atau sudah kedaluwarsa.']);
    }
}
