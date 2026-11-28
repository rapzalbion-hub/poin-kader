<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Terjadi Kesalahan') — {{ config('app.name', 'POIN KADER') }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="pk-guest-body">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-8 col-lg-5 text-center">
                <div class="mb-3">
                    <img src="{{ asset('images/logo/ranting-nglarangan.png') }}"
                         alt="Logo IPNU dan IPPNU Ranting Nglarangan"
                         style="max-width: 120px; height: auto;">
                </div>

                <div class="card pk-guest-card border-0 p-4 p-sm-5">
                    <div class="mb-3">
                        <span class="pk-badge pk-badge-primary px-3 py-2 fs-6">
                            Kode @yield('code')
                        </span>
                    </div>

                    <h1 class="h4 fw-bold mb-2" style="color: var(--pk-heading);">
                        @yield('heading')
                    </h1>

                    <p class="text-muted small mb-4">
                        @yield('message')
                    </p>

                    <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
                        <a href="{{ url('/') }}" class="btn btn-primary px-4">
                            <i class="bi bi-house-door" aria-hidden="true"></i>
                            <span>Kembali ke Beranda</span>
                        </a>
                    </div>
                </div>

                <div class="text-muted small mt-3">
                    IPNU &amp; IPPNU Ranting Nglarangan, Kec. Kanor
                </div>
            </div>
        </div>
    </div>
</body>
</html>
