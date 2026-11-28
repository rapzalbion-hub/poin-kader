<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name') . ' — Sistem Apresiasi dan Monitoring Aktivitas Kader IPNU & IPPNU')</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column min-vh-100">
    {{-- Navbar Publik --}}
    <header class="pk-public-navbar sticky-top">
        <div class="container">
            <nav class="navbar navbar-expand-lg p-0" aria-label="Navigasi publik">
                <x-logo variant="compact" />

                <button class="navbar-toggler border-0"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#pkPublicNavbar"
                        aria-controls="pkPublicNavbar"
                        aria-expanded="false"
                        aria-label="Buka navigasi">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="pkPublicNavbar">
                    <ul class="navbar-nav mx-auto my-2 my-lg-0 gap-lg-1">
                        <li class="nav-item">
                            <a class="nav-link" href="#beranda">Beranda</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#tentang">Tentang</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#fitur">Fitur</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#panduan">Panduan</a>
                        </li>
                    </ul>

                    <div class="d-flex align-items-center gap-2 pb-2 pb-lg-0">
                        @auth
                            <a href="{{ \App\Services\AuthService::dashboardRouteForRole(auth()->user()->role) }}"
                               class="btn btn-primary px-4">
                                <i class="bi bi-speedometer2" aria-hidden="true"></i>
                                <span>Dashboard</span>
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-primary px-4">
                                <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                                <span>Masuk</span>
                            </a>
                        @endauth
                    </div>
                </div>
            </nav>
        </div>
    </header>

    {{-- Konten Utama --}}
    <main class="flex-grow-1">
        @yield('content')
    </main>

    {{-- Footer Publik --}}
    <footer class="pk-public-footer">
        <div class="container">
            <div class="row gy-3 align-items-center justify-content-between">
                <div class="col-12 col-md-7">
                    <x-logo variant="compact" />
                    <p class="text-muted small mb-0 mt-2">
                        Sistem Apresiasi dan Monitoring Aktivitas Kader IPNU &amp; IPPNU Ranting Nglarangan, Kec. Kanor.
                    </p>
                </div>
                <div class="col-12 col-md-5 text-md-end">
                    <div class="small fw-semibold text-dark">IPNU &amp; IPPNU Ranting Nglarangan, Kec. Kanor</div>
                    <div class="text-muted small">&copy; {{ date('Y') }} {{ config('app.name') }}. Hak cipta dilindungi.</div>
                </div>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
