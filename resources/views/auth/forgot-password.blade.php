@extends('layouts.guest')

@section('title', 'Lupa Kata Sandi')

@section('content')
    <h2 class="h5 fw-bold mb-1">Lupa Kata Sandi</h2>
    <p class="text-muted small mb-3">
        Pengaturan ulang kata sandi mandiri hanya tersedia bagi akun yang sudah memiliki alamat email terdaftar.
    </p>

    @if (! $mailerReady)
        <x-alert
            type="warning"
            message="Layanan pengiriman email (SMTP) pada sistem ini belum dikonfigurasi. Silakan hubungi Admin Utama atau Pengurus Ranting Nglarangan untuk mengatur ulang kata sandi akun Anda."
            :dismissible="false" />

        <div class="d-grid mt-3">
            <a href="{{ route('login') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Kembali ke Halaman Masuk</span>
            </a>
        </div>
    @else
        <x-alert />

        @if ($errors->any())
            <x-alert type="danger" :message="$errors->first()" :dismissible="false" />
        @endif

        <form method="POST" action="{{ route('password.email') }}" novalidate>
            @csrf

            <x-form-input
                name="email"
                type="email"
                label="Alamat Email Terdaftar"
                icon="bi-envelope"
                placeholder="nama@contoh.id"
                helper="Jika akun Anda tidak memiliki email, hubungi Admin Utama atau Pengurus."
                autocomplete="email"
                autofocus
                :required="true" />

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary fw-semibold py-2" data-loading-text="Mengirim tautan...">
                    <i class="bi bi-send" aria-hidden="true"></i>
                    <span>Kirim Tautan Atur Ulang</span>
                </button>
                <a href="{{ route('login') }}" class="btn btn-light text-muted">
                    <span>Kembali ke Halaman Masuk</span>
                </a>
            </div>
        </form>
    @endif
@endsection
