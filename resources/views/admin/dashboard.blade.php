<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Admin Utama — {{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
    <div class="container py-5">
        <div class="card mx-auto" style="max-width: 600px;">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span class="badge bg-success">{{ auth()->user()->role->label() }}</span>
                    <span class="text-muted small">{{ config('app.name') }}</span>
                </div>
                <h1 class="h4 fw-bold mb-2">Selamat datang, {{ auth()->user()->name }}</h1>
                <p class="text-muted mb-4">
                    Username: <strong>{{ auth()->user()->username }}</strong> |
                    Peran: <strong>{{ auth()->user()->role->label() }}</strong>
                </p>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger" data-loading-text="Keluar...">
                        <i class="bi bi-box-arrow-right me-1"></i> Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
