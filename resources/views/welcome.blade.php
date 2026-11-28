<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
    <div class="container py-5">
        <div class="text-center mb-4">
            <img src="{{ asset('images/logo/ranting-nglarangan.png') }}"
                 alt="Logo IPNU dan IPPNU Ranting Nglarangan"
                 style="max-width: 220px;"
                 class="mb-3">
            <h1 class="fw-bold">{{ config('app.name') }}</h1>
            <p class="text-muted">Mencatat Aktivitas, Mengapresiasi Kontribusi, Membangun Kader yang Aktif.</p>
        </div>

        <div class="card mx-auto" style="max-width: 640px;">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-check-circle-fill text-success"></i> Tahap 1: uji lingkungan</h5>
                <ul class="mb-3">
                    <li>Laravel: <strong>{{ app()->version() }}</strong></li>
                    <li>PHP: <strong>{{ PHP_VERSION }}</strong></li>
                    <li>Locale: <strong>{{ app()->getLocale() }}</strong></li>
                    <li>Zona waktu: <strong>{{ config('app.timezone') }}</strong></li>
                    <li>Waktu sekarang: <strong>{{ now()->format('d-m-Y H:i') }}</strong></li>
                </ul>

                <div class="row g-2 mb-3">
                    <div class="col"><div class="pk-swatch" style="background:#047857"></div><small>Primary</small></div>
                    <div class="col"><div class="pk-swatch" style="background:#065F46"></div><small>Dark</small></div>
                    <div class="col"><div class="pk-swatch" style="background:#10B981"></div><small>Accent</small></div>
                    <div class="col"><div class="pk-swatch" style="background:#D1FAE5"></div><small>Light</small></div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#ujiModal">
                        <i class="bi bi-box-arrow-in-right"></i> Uji tombol dan modal
                    </button>
                    @auth
                        <a href="{{ \App\Services\AuthService::dashboardRouteForRole(auth()->user()->role) }}" class="btn btn-outline-primary">
                            <i class="bi bi-speedometer2"></i> Ke Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-outline-primary">
                            <i class="bi bi-person-lock"></i> Masuk
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="ujiModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body text-center py-4">
                    <i class="bi bi-emoji-smile fs-1 text-success"></i>
                    <p class="mt-2 mb-0">JavaScript Bootstrap berfungsi.</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>