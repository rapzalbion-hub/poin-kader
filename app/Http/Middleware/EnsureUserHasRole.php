<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Memastikan pengguna memiliki salah satu role yang diizinkan (mis. role:admin atau role:admin,pengurus).
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null || $user->role === null) {
            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        $allowedRoles = array_map(
            fn (string $role) => strtolower(trim($role)),
            $roles
        );

        if (! in_array($user->role->value, $allowedRoles, true)) {
            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        return $next($request);
    }
}
