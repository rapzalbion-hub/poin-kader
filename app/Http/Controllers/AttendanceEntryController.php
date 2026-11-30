<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AttendanceEntryController extends Controller
{
    /**
     * GET /presensi?t=...
     * Mengarahkan pengguna ke halaman scan sesuai role masing-masing.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()
                ->route('admin.dashboard')
                ->with('warning', 'Akun Admin tidak memiliki profil keanggotaan.');
        }

        $token = trim((string) $request->query('t', ''));
        $params = $token !== '' ? ['t' => $token] : [];

        if ($user->isPengurus()) {
            return redirect()->route('pengurus.scan.index', $params);
        }

        if ($user->isAnggota()) {
            return redirect()->route('anggota.scan.index', $params);
        }

        return redirect()->to(AuthService::dashboardRouteForRole($user->role));
    }
}
