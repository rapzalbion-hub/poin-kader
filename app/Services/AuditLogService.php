<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogService
{
    public function record(
        string $action,
        ?User $user = null,
        ?string $userLabel = null,
        ?string $description = null,
        ?string $auditableType = null,
        ?int $auditableId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?Request $request = null,
    ): AuditLog {
        $request ??= request();

        $resolvedLabel = $userLabel;
        if ($resolvedLabel === null && $user !== null) {
            $resolvedLabel = "{$user->name} ({$user->username})";
        }

        if ($resolvedLabel !== null) {
            $resolvedLabel = $this->cleanControlCharacters($resolvedLabel);
            $resolvedLabel = mb_substr($resolvedLabel, 0, 100);
        }

        $userAgent = $request?->userAgent();
        if ($userAgent !== null) {
            $userAgent = $this->cleanControlCharacters($userAgent);
            $userAgent = mb_substr($userAgent, 0, 255);
        }

        return AuditLog::create([
            'user_id' => $user?->id,
            'user_label' => $resolvedLabel,
            'action' => $action,
            'description' => $description,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId,
            'old_values' => $oldValues !== null ? $this->scrubSensitiveKeys($oldValues) : null,
            'new_values' => $newValues !== null ? $this->scrubSensitiveKeys($newValues) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $userAgent,
        ]);
    }

    /**
     * Saring key rahasia secara rekursif agar tidak pernah tersimpan ke audit_logs.
     */
    private function scrubSensitiveKeys(array $values): array
    {
        $forbiddenKeys = [
            'password',
            'password_confirmation',
            'current_password',
            'new_password',
            'remember_token',
            'token',
            'token_hash',
            'token_encrypted',
            'manual_code',
            'manual_code_hash',
            'manual_code_encrypted',
            'code',
            't',
        ];

        $cleaned = [];
        foreach ($values as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), $forbiddenKeys, true)) {
                continue;
            }

            $cleaned[$key] = is_array($value)
                ? $this->scrubSensitiveKeys($value)
                : $value;
        }

        return $cleaned;
    }

    public function recordLogin(User $user, Request $request): AuditLog
    {
        return $this->record(
            action: 'login',
            user: $user,
            description: 'Pengguna berhasil masuk.',
            auditableType: User::class,
            auditableId: $user->id,
            request: $request,
        );
    }

    public function recordFailedLogin(string $identity, ?User $user, Request $request, string $reason = 'Kredensial tidak valid atau akun nonaktif.'): AuditLog
    {
        $label = $user !== null
            ? "{$user->name} ({$user->username})"
            : $this->sanitizeUnknownIdentityLabel($identity);

        return $this->record(
            action: 'login_gagal',
            user: $user,
            userLabel: $label,
            description: $reason,
            auditableType: $user !== null ? User::class : null,
            auditableId: $user?->id,
            request: $request,
        );
    }

    public function recordLoginLocked(string $identity, ?User $user, Request $request, string $reason = 'Percobaan masuk dikunci sementara karena melebihi batas.'): AuditLog
    {
        $label = $user !== null
            ? "{$user->name} ({$user->username})"
            : $this->sanitizeUnknownIdentityLabel($identity);

        return $this->record(
            action: 'login_terkunci',
            user: $user,
            userLabel: $label,
            description: $reason,
            auditableType: $user !== null ? User::class : null,
            auditableId: $user?->id,
            request: $request,
        );
    }

    public function recordLogout(?User $user, Request $request, string $description = 'Pengguna keluar dari sesi.'): AuditLog
    {
        return $this->record(
            action: 'logout',
            user: $user,
            description: $description,
            auditableType: $user !== null ? User::class : null,
            auditableId: $user?->id,
            request: $request,
        );
    }

    public function recordPasswordReset(User $user, Request $request): AuditLog
    {
        return $this->record(
            action: 'password_reset',
            user: $user,
            description: 'Kata sandi diatur ulang melalui tautan email.',
            auditableType: User::class,
            auditableId: $user->id,
            request: $request,
        );
    }

    /**
     * Untuk akun tidak ditemukan: simpan input HANYA jika cocok pola username
     * (/^[a-z0-9._-]{3,50}$/) atau email valid (maks 100 karakter, tanpa karakter kontrol).
     * Selain itu simpan "[input tidak valid]".
     */
    public function sanitizeUnknownIdentityLabel(string $identity): string
    {
        $cleaned = strtolower(trim($this->cleanControlCharacters($identity)));

        if ($cleaned === '' || mb_strlen($cleaned) > 100) {
            return '[input tidak valid]';
        }

        $isValidUsername = (bool) preg_match('/^[a-z0-9._-]{3,50}$/', $cleaned);
        $isValidEmail = filter_var($cleaned, FILTER_VALIDATE_EMAIL) !== false;

        if (! $isValidUsername && ! $isValidEmail) {
            return '[input tidak valid]';
        }

        return mb_substr($cleaned, 0, 100);
    }

    private function cleanControlCharacters(string $value): string
    {
        return (string) preg_replace('/[\x00-\x1F\x7F]/u', '', $value);
    }
}
