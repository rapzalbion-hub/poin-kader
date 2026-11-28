<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Autentikasi') — {{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="pk-guest-body">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-8 col-lg-5 col-xl-4">
                <div class="text-center mb-4">
                    <x-logo max-width="145px" class="mb-2" />
                    <h1 class="h4 fw-bold mb-1" style="color: var(--pk-primary);">
                        {{ config('app.name') }}
                    </h1>
                    <p class="text-muted small mb-0">
                        IPNU &amp; IPPNU Ranting Nglarangan, Kec. Kanor
                    </p>
                </div>

                <div class="card pk-guest-card border-0">
                    <div class="card-body p-4 p-sm-4">
                        @yield('content')
                    </div>
                </div>

                <div class="text-center mt-3">
                    <a href="{{ url('/') }}" class="small text-muted text-decoration-none">
                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
