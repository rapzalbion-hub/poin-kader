<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public const MAX_ATTEMPTS = 5;

    public const IP_MAX_ATTEMPTS = 20;

    public const DECAY_SECONDS = 60;

    public const GENERIC_FAILED_MESSAGE = 'Username/email atau kata sandi tidak sesuai, atau akun tidak dapat diakses.';

    /**
     * Hash dummy bcrypt untuk menjaga waktu eksekusi tetap konsisten
     * saat akun tidak ditemukan (mencegah timing attack).
     */
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function throttleKey(string $identity, string $ip): string
    {
        return 'login:'.strtolower(trim($identity)).'|'.$ip;
    }

    public function ipThrottleKey(string $ip): string
    {
        return 'login:ip|'.$ip;
    }

    /**
     * Proses percobaan login. Melempar ValidationException bila gagal atau terkena rate limit.
     */
    public function attemptLogin(string $identity, string $password, bool $remember, Request $request): User
    {
        $normalizedIdentity = strtolower(trim($identity));
        $ip = (string) $request->ip();
        $identityKey = $this->throttleKey($normalizedIdentity, $ip);
        $ipKey = $this->ipThrottleKey($ip);

        // 1. Cek limiter IP terlebih dahulu sebelum menyentuh database / audit log
        if (RateLimiter::tooManyAttempts($ipKey, self::IP_MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($ipKey);

            throw ValidationException::withMessages([
                'identity' => [
                    "Terlalu banyak percobaan masuk dari alamat IP ini. Silakan coba lagi dalam {$seconds} detik.",
                ],
            ]);
        }

        // 2. Cek limiter kombinasi identitas + IP sebelum menulis audit log
        if (RateLimiter::tooManyAttempts($identityKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($identityKey);

            throw ValidationException::withMessages([
                'identity' => [
                    "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
                ],
            ]);
        }

        $user = $this->findUserByIdentity($normalizedIdentity);

        if ($user === null) {
            Hash::check($password, self::DUMMY_HASH);

            $this->registerFailedAttempt(
                identityKey: $identityKey,
                ipKey: $ipKey,
                normalizedIdentity: $normalizedIdentity,
                user: null,
                request: $request,
                reason: 'Percobaan masuk gagal: akun tidak ditemukan.',
            );

            throw ValidationException::withMessages([
                'identity' => [self::GENERIC_FAILED_MESSAGE],
            ]);
        }

        $passwordMatches = Hash::check($password, $user->password);

        if (! $passwordMatches || ! $user->is_active) {
            $reason = ! $passwordMatches
                ? 'Percobaan masuk gagal: kata sandi salah.'
                : 'Percobaan masuk gagal: akun berstatus nonaktif.';

            $this->registerFailedAttempt(
                identityKey: $identityKey,
                ipKey: $ipKey,
                normalizedIdentity: $normalizedIdentity,
                user: $user,
                request: $request,
                reason: $reason,
            );

            throw ValidationException::withMessages([
                'identity' => [self::GENERIC_FAILED_MESSAGE],
            ]);
        }

        // Reset hitungan saat login sukses
        RateLimiter::clear($identityKey);
        RateLimiter::clear($ipKey);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        $user->last_login_at = now();
        $user->save();

        $this->auditLogService->recordLogin($user, $request);

        return $user;
    }

    private function registerFailedAttempt(
        string $identityKey,
        string $ipKey,
        string $normalizedIdentity,
        ?User $user,
        Request $request,
        string $reason,
    ): void {
        $ipAttempts = RateLimiter::hit($ipKey, self::DECAY_SECONDS);
        $identityAttempts = RateLimiter::hit($identityKey, self::DECAY_SECONDS);

        $this->auditLogService->recordFailedLogin(
            identity: $normalizedIdentity,
            user: $user,
            request: $request,
            reason: $reason,
        );

        // Catat tepat SATU baris login_terkunci saat ambang kunci pertama kali tercapai
        if ($identityAttempts === self::MAX_ATTEMPTS) {
            $this->auditLogService->recordLoginLocked(
                identity: $normalizedIdentity,
                user: $user,
                request: $request,
                reason: 'Batas 5 kali percobaan masuk gagal per identitas+IP tercapai; akses dikunci sementara.',
            );
        } elseif ($ipAttempts === self::IP_MAX_ATTEMPTS) {
            $this->auditLogService->recordLoginLocked(
                identity: $normalizedIdentity,
                user: $user,
                request: $request,
                reason: 'Batas 20 kali percobaan masuk gagal per IP tercapai; akses dikunci sementara.',
            );
        }
    }

    public function logout(Request $request, string $description = 'Pengguna keluar dari sesi.'): void
    {
        /** @var User|null $user */
        $user = Auth::user();

        if ($user !== null) {
            $this->auditLogService->recordLogout($user, $request, $description);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    public function findUserByIdentity(string $normalizedIdentity): ?User
    {
        return User::query()
            ->whereRaw('LOWER(username) = ?', [$normalizedIdentity])
            ->orWhere(function ($query) use ($normalizedIdentity) {
                $query->whereNotNull('email')
                    ->whereRaw('LOWER(email) = ?', [$normalizedIdentity]);
            })
            ->first();
    }

    public static function dashboardRouteForRole(?UserRole $role): string
    {
        return match ($role) {
            UserRole::Admin => route('admin.dashboard'),
            UserRole::Pengurus => route('pengurus.dashboard'),
            UserRole::Anggota => route('anggota.dashboard'),
            default => url('/'),
        };
    }

    public function isPasswordResetMailerReady(): bool
    {
        $defaultMailer = (string) config('mail.default', 'log');

        if (in_array($defaultMailer, ['log', 'array', ''], true)) {
            return false;
        }

        if ($defaultMailer === 'smtp') {
            $host = trim((string) config('mail.mailers.smtp.host', ''));
            if ($host === '') {
                return false;
            }
        }

        return true;
    }
}
