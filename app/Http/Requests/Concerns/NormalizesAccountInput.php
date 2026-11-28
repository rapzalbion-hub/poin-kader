<?php

namespace App\Http\Requests\Concerns;

use App\Models\Member;
use App\Models\User;
use Closure;

trait NormalizesAccountInput
{
    protected function normalizeAccountFields(): void
    {
        $merged = [];

        if ($this->has('name')) {
            $merged['name'] = trim((string) $this->input('name'));
        }

        if ($this->has('username')) {
            $merged['username'] = strtolower(trim((string) $this->input('username')));
        }

        if ($this->has('email')) {
            $email = strtolower(trim((string) $this->input('email')));
            $merged['email'] = $email === '' ? null : $email;
        }

        if ($this->has('nia')) {
            $nia = trim((string) $this->input('nia'));
            $merged['nia'] = $nia === '' ? null : $nia;
        }

        if ($this->has('phone')) {
            $merged['phone'] = $this->normalizeIndonesianPhone($this->input('phone'));
        }

        if ($this->has('position')) {
            $pos = trim((string) $this->input('position'));
            $merged['position'] = $pos === '' ? null : $pos;
        }

        if ($this->has('address')) {
            $addr = trim((string) $this->input('address'));
            $merged['address'] = $addr === '' ? null : $addr;
        }

        if (! empty($merged)) {
            $this->merge($merged);
        }
    }

    /**
     * Normalisasi nomor HP Indonesia: menghapus spasi, strip, titik, atau tanda kurung.
     * Nilai kosong diubah menjadi null.
     */
    protected function normalizeIndonesianPhone(mixed $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $cleaned = preg_replace('/[\s.\-()]+/', '', trim((string) $raw));
        if ($cleaned === '' || $cleaned === null) {
            return null;
        }

        return $cleaned;
    }

    /**
     * Rule keunikan username (case-insensitive, TERMASUK baris soft-deleted).
     */
    protected function uniqueUsernameRule(?int $ignoreUserId = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($ignoreUserId): void {
            $normalized = strtolower(trim((string) $value));
            if ($normalized === '') {
                return;
            }

            $query = User::withTrashed()->whereRaw('LOWER(username) = ?', [$normalized]);
            if ($ignoreUserId !== null) {
                $query->where('id', '!=', $ignoreUserId);
            }

            if ($query->exists()) {
                $fail('Username sudah digunakan (termasuk oleh akun yang pernah dinonaktifkan/dihapus).');
            }
        };
    }

    /**
     * Rule keunikan email (case-insensitive, TERMASUK baris soft-deleted).
     */
    protected function uniqueEmailRule(?int $ignoreUserId = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($ignoreUserId): void {
            $normalized = strtolower(trim((string) $value));
            if ($normalized === '') {
                return;
            }

            $query = User::withTrashed()
                ->whereNotNull('email')
                ->whereRaw('LOWER(email) = ?', [$normalized]);

            if ($ignoreUserId !== null) {
                $query->where('id', '!=', $ignoreUserId);
            }

            if ($query->exists()) {
                $fail('Alamat email sudah terdaftar pada akun lain.');
            }
        };
    }

    /**
     * Rule keunikan NIA pada tabel members (TERMASUK baris soft-deleted).
     */
    protected function uniqueNiaRule(?int $ignoreMemberId = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($ignoreMemberId): void {
            $trimmed = trim((string) $value);
            if ($trimmed === '') {
                return;
            }

            $query = Member::withTrashed()->where('nia', $trimmed);
            if ($ignoreMemberId !== null) {
                $query->where('id', '!=', $ignoreMemberId);
            }

            if ($query->exists()) {
                $fail('Nomor Induk Anggota (NIA) sudah terdaftar pada anggota lain.');
            }
        };
    }
}
