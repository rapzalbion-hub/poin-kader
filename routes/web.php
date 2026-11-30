<?php

use App\Http\Controllers\Admin\ActivityController as AdminActivityController;
use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\Admin\PengurusController as AdminPengurusController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\QrSessionController as AdminQrSessionController;
use App\Http\Controllers\Anggota\ActivityController as AnggotaActivityController;
use App\Http\Controllers\Anggota\DashboardController as AnggotaDashboardController;
use App\Http\Controllers\Anggota\MyAttendanceController as AnggotaMyAttendanceController;
use App\Http\Controllers\Anggota\ProfileController as AnggotaProfileController;
use App\Http\Controllers\Anggota\ScanAttendanceController as AnggotaScanAttendanceController;
use App\Http\Controllers\AttendanceEntryController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Pengurus\ActivityController as PengurusActivityController;
use App\Http\Controllers\Pengurus\AttendanceController as PengurusAttendanceController;
use App\Http\Controllers\Pengurus\DashboardController as PengurusDashboardController;
use App\Http\Controllers\Pengurus\MemberController as PengurusMemberController;
use App\Http\Controllers\Pengurus\MyAttendanceController as PengurusMyAttendanceController;
use App\Http\Controllers\Pengurus\ProfileController as PengurusProfileController;
use App\Http\Controllers\Pengurus\QrSessionController as PengurusQrSessionController;
use App\Http\Controllers\Pengurus\ScanAttendanceController as PengurusScanAttendanceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing');
})->name('home');

if (app()->environment('local')) {
    Route::get('/dev/komponen', function () {
        return view('dev.components');
    })->name('dev.components');
}

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Pintu masuk hasil pindai QR Code eksternal (/presensi?t=TOKEN)
    Route::get('/presensi', AttendanceEntryController::class)->name('attendance.entry');

    // ===== Area Admin Utama =====
    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:admin')
        ->group(function (): void {
            Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

            // Manajemen Pengurus (Tanpa destroy / hapus akun)
            Route::get('/pengurus', [AdminPengurusController::class, 'index'])->name('pengurus.index');
            Route::get('/pengurus/create', [AdminPengurusController::class, 'create'])->name('pengurus.create');
            Route::post('/pengurus', [AdminPengurusController::class, 'store'])->name('pengurus.store');
            Route::get('/pengurus/{pengurus}', [AdminPengurusController::class, 'show'])->name('pengurus.show');
            Route::get('/pengurus/{pengurus}/edit', [AdminPengurusController::class, 'edit'])->name('pengurus.edit');
            Route::put('/pengurus/{pengurus}', [AdminPengurusController::class, 'update'])->name('pengurus.update');
            Route::patch('/pengurus/{pengurus}/toggle-status', [AdminPengurusController::class, 'toggleStatus'])->name('pengurus.toggle-status');
            Route::post('/pengurus/{pengurus}/reset-password', [AdminPengurusController::class, 'resetPassword'])->name('pengurus.reset-password');

            // Manajemen Anggota (Oleh Admin Utama)
            Route::get('/members', [AdminMemberController::class, 'index'])->name('members.index');
            Route::get('/members/create', [AdminMemberController::class, 'create'])->name('members.create');
            Route::post('/members', [AdminMemberController::class, 'store'])->name('members.store');
            Route::get('/members/{member}', [AdminMemberController::class, 'show'])->name('members.show');
            Route::get('/members/{member}/edit', [AdminMemberController::class, 'edit'])->name('members.edit');
            Route::put('/members/{member}', [AdminMemberController::class, 'update'])->name('members.update');
            Route::patch('/members/{member}/toggle-status', [AdminMemberController::class, 'toggleStatus'])->name('members.toggle-status');
            Route::post('/members/{member}/reset-password', [AdminMemberController::class, 'resetPassword'])->name('members.reset-password');

            // Manajemen Kegiatan (Oleh Admin Utama)
            Route::get('/activities', [AdminActivityController::class, 'index'])->name('activities.index');
            Route::get('/activities/create', [AdminActivityController::class, 'create'])->name('activities.create');
            Route::post('/activities', [AdminActivityController::class, 'store'])->name('activities.store');
            Route::get('/activities/{activity}', [AdminActivityController::class, 'show'])->name('activities.show');
            Route::get('/activities/{activity}/edit', [AdminActivityController::class, 'edit'])->name('activities.edit');
            Route::put('/activities/{activity}', [AdminActivityController::class, 'update'])->name('activities.update');
            Route::delete('/activities/{activity}', [AdminActivityController::class, 'destroy'])->name('activities.destroy');
            Route::patch('/activities/{activity}/status', [AdminActivityController::class, 'transitionStatus'])->name('activities.status');

            // Sesi QR Presensi (Oleh Admin Utama)
            Route::get('/qr-sessions', [AdminQrSessionController::class, 'index'])->name('qr-sessions.index');
            Route::post('/qr-sessions', [AdminQrSessionController::class, 'store'])->name('qr-sessions.store');
            Route::get('/qr-sessions/{qr_session}', [AdminQrSessionController::class, 'show'])->name('qr-sessions.show');
            Route::patch('/qr-sessions/{qr_session}/close', [AdminQrSessionController::class, 'close'])->name('qr-sessions.close');

            // Verifikasi Presensi (Oleh Admin Utama)
            Route::get('/attendances', [AdminAttendanceController::class, 'index'])->name('attendances.index');
            Route::get('/attendances/{attendance}', [AdminAttendanceController::class, 'show'])->name('attendances.show');
            Route::patch('/attendances/{attendance}/approve', [AdminAttendanceController::class, 'approve'])->name('attendances.approve');
            Route::patch('/attendances/{attendance}/reject', [AdminAttendanceController::class, 'reject'])->name('attendances.reject');
            Route::patch('/attendances/{attendance}/reopen', [AdminAttendanceController::class, 'reopen'])->name('attendances.reopen');

            // Profil Admin Utama (Tanpa route unggah foto karena Admin tidak memiliki baris members)
            Route::get('/profile', [AdminProfileController::class, 'show'])->name('profile.show');
            Route::put('/profile', [AdminProfileController::class, 'update'])->name('profile.update');
            Route::put('/profile/password', [AdminProfileController::class, 'updatePassword'])->name('profile.password.update');
        });

    // ===== Area Pengurus =====
    Route::prefix('pengurus')
        ->name('pengurus.')
        ->middleware('role:pengurus')
        ->group(function (): void {
            Route::get('/dashboard', [PengurusDashboardController::class, 'index'])->name('dashboard');

            // Manajemen Anggota (Oleh Pengurus)
            Route::get('/members', [PengurusMemberController::class, 'index'])->name('members.index');
            Route::get('/members/create', [PengurusMemberController::class, 'create'])->name('members.create');
            Route::post('/members', [PengurusMemberController::class, 'store'])->name('members.store');
            Route::get('/members/{member}', [PengurusMemberController::class, 'show'])->name('members.show');
            Route::get('/members/{member}/edit', [PengurusMemberController::class, 'edit'])->name('members.edit');
            Route::put('/members/{member}', [PengurusMemberController::class, 'update'])->name('members.update');
            Route::patch('/members/{member}/toggle-status', [PengurusMemberController::class, 'toggleStatus'])->name('members.toggle-status');
            Route::post('/members/{member}/reset-password', [PengurusMemberController::class, 'resetPassword'])->name('members.reset-password');

            // Manajemen Kegiatan (Oleh Pengurus)
            Route::get('/activities', [PengurusActivityController::class, 'index'])->name('activities.index');
            Route::get('/activities/create', [PengurusActivityController::class, 'create'])->name('activities.create');
            Route::post('/activities', [PengurusActivityController::class, 'store'])->name('activities.store');
            Route::get('/activities/{activity}', [PengurusActivityController::class, 'show'])->name('activities.show');
            Route::get('/activities/{activity}/edit', [PengurusActivityController::class, 'edit'])->name('activities.edit');
            Route::put('/activities/{activity}', [PengurusActivityController::class, 'update'])->name('activities.update');
            Route::delete('/activities/{activity}', [PengurusActivityController::class, 'destroy'])->name('activities.destroy');
            Route::patch('/activities/{activity}/status', [PengurusActivityController::class, 'transitionStatus'])->name('activities.status');

            // Sesi QR Presensi (Oleh Pengurus)
            Route::get('/qr-sessions', [PengurusQrSessionController::class, 'index'])->name('qr-sessions.index');
            Route::post('/qr-sessions', [PengurusQrSessionController::class, 'store'])->name('qr-sessions.store');
            Route::get('/qr-sessions/{qr_session}', [PengurusQrSessionController::class, 'show'])->name('qr-sessions.show');
            Route::patch('/qr-sessions/{qr_session}/close', [PengurusQrSessionController::class, 'close'])->name('qr-sessions.close');

            // Verifikasi Presensi (Oleh Pengurus)
            Route::get('/attendances', [PengurusAttendanceController::class, 'index'])->name('attendances.index');
            Route::get('/attendances/{attendance}', [PengurusAttendanceController::class, 'show'])->name('attendances.show');
            Route::patch('/attendances/{attendance}/approve', [PengurusAttendanceController::class, 'approve'])->name('attendances.approve');
            Route::patch('/attendances/{attendance}/reject', [PengurusAttendanceController::class, 'reject'])->name('attendances.reject');
            Route::patch('/attendances/{attendance}/reopen', [PengurusAttendanceController::class, 'reopen'])->name('attendances.reopen');

            // Scan QR & Riwayat Presensi Pribadi Pengurus
            Route::get('/scan', [PengurusScanAttendanceController::class, 'index'])->name('scan.index');
            Route::post('/scan', [PengurusScanAttendanceController::class, 'store'])->name('scan.store');
            Route::get('/my-attendances', [PengurusMyAttendanceController::class, 'index'])->name('my-attendances.index');

            // Profil Pengurus
            Route::get('/profile', [PengurusProfileController::class, 'show'])->name('profile.show');
            Route::put('/profile', [PengurusProfileController::class, 'update'])->name('profile.update');
            Route::post('/profile/photo', [PengurusProfileController::class, 'updatePhoto'])->name('profile.photo.update');
            Route::put('/profile/password', [PengurusProfileController::class, 'updatePassword'])->name('profile.password.update');
        });

    // ===== Area Anggota =====
    Route::prefix('anggota')
        ->name('anggota.')
        ->middleware('role:anggota')
        ->group(function (): void {
            Route::get('/dashboard', [AnggotaDashboardController::class, 'index'])->name('dashboard');

            // Daftar & Detail Kegiatan (Hanya Baca)
            Route::get('/activities', [AnggotaActivityController::class, 'index'])->name('activities.index');
            Route::get('/activities/{member_activity}', [AnggotaActivityController::class, 'show'])->name('activities.show');

            // Scan QR & Riwayat Presensi Anggota
            Route::get('/scan', [AnggotaScanAttendanceController::class, 'index'])->name('scan.index');
            Route::post('/scan', [AnggotaScanAttendanceController::class, 'store'])->name('scan.store');
            Route::get('/attendances', [AnggotaMyAttendanceController::class, 'index'])->name('attendances.index');

            // Profil Anggota
            Route::get('/profile', [AnggotaProfileController::class, 'show'])->name('profile.show');
            Route::put('/profile', [AnggotaProfileController::class, 'update'])->name('profile.update');
            Route::post('/profile/photo', [AnggotaProfileController::class, 'updatePhoto'])->name('profile.photo.update');
            Route::put('/profile/password', [AnggotaProfileController::class, 'updatePassword'])->name('profile.password.update');
        });
});
