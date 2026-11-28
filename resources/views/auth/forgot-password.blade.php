@extends('layouts.auth')

@section('title', 'Lupa Kata Sandi')

@section('content')
    <h2 class="h5 fw-bold mb-1">Lupa Kata Sandi</h2>
    <p class="text-muted small mb-3">
        Pengaturan ulang kata sandi mandiri hanya tersedia bagi akun yang sudah memiliki alamat email terdaftar.
    </p>

    @if (! $mailerReady)
        <div class="alert alert-warning small" role="alert">
            <div class="fw-semibold mb-1">
                <i class="bi bi-info-circle-fill me-1"></i> Pengiriman Email Belum Aktif
            </div>
            Layanan pengiriman email (SMTP) pada sistem ini belum dikonfigurasi.
            Silakan hubungi <strong>Admin Utama</strong> atau <strong>Pengurus</strong> Ranting Nglarangan untuk membantu mengatur ulang kata sandi akun Anda.
        </div>

        <div class="d-grid mt-3">
            <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Halaman Masuk
            </a>
        </div>
    @else
        @if (session('status'))
            <div class="alert alert-success small py-2" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i> {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger small py-2" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" novalidate>
            @csrf

            <div class="mb-3">
                <label for="email" class="form-label small fw-semibold">Alamat Email Terdaftar</label>
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted">
                        <i class="bi bi-envelope"></i>
                    </span>
                    <input type="email"
                           id="email"
                           name="email"
                           value="{{ old('email') }}"
                           class="form-control @error('email') is-invalid @enderror"
                           placeholder="nama@contoh.id"
                           autocomplete="email"
                           autofocus
                           required>
                </div>
                <div class="form-text small">
                    Jika akun Anda tidak memiliki email, hubungi Admin Utama atau Pengurus.
                </div>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary fw-semibold py-2" data-loading-text="Mengirim tautan...">
                    <i class="bi bi-send me-1"></i> Kirim Tautan Atur Ulang
                </button>
                <a href="{{ route('login') }}" class="btn btn-light btn-sm text-muted">
                    Kembali ke Halaman Masuk
                </a>
            </div>
        </form>
    @endif
@endsection
