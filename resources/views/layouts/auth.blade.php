<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') — {{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="d-flex align-items-center min-vh-100 py-4">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
                <div class="text-center mb-4">
                    <a href="{{ url('/') }}" class="text-decoration-none">
                        <img src="{{ asset('images/logo/ranting-nglarangan.png') }}"
                             alt="Logo IPNU dan IPPNU Ranting Nglarangan"
                             style="max-width: 140px;"
                             class="mb-2">
                    </a>
                    <h1 class="h4 fw-bold mb-1" style="color: var(--pk-primary);">
                        {{ config('app.name') }}
                    </h1>
                    <p class="text-muted small mb-0">
                        {{ config('poinkader.organization.name', 'IPNU & IPPNU Ranting Nglarangan') }}
                        — {{ config('poinkader.organization.location', 'Kecamatan Kanor') }}
                    </p>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        @yield('content')
                    </div>
                </div>

                <div class="text-center mt-3">
                    <a href="{{ url('/') }}" class="small text-muted text-decoration-none">
                        <i class="bi bi-arrow-left"></i> Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
