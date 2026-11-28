@extends('layouts.guest')

@section('title', 'Atur Ulang Kata Sandi')

@section('content')
    <h2 class="h5 fw-bold mb-1">Atur Ulang Kata Sandi</h2>
    <p class="text-muted small mb-3">
        Masukkan kata sandi baru minimal 8 karakter yang mengandung kombinasi huruf dan angka.
    </p>

    @if (! $mailerReady)
        <x-alert
            type="warning"
            message="Layanan pengiriman email belum dikonfigurasi. Silakan hubungi Admin Utama atau Pengurus."
            :dismissible="false" />
    @else
        @if ($errors->any())
            <x-alert type="danger" :message="$errors->first()" :dismissible="false" />
        @endif

        <form method="POST" action="{{ route('password.update') }}" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <x-form-input
                name="email"
                type="email"
                label="Alamat Email"
                icon="bi-envelope"
                :value="$email"
                autocomplete="email"
                :required="true" />

            <x-password-input
                name="password"
                label="Kata Sandi Baru"
                placeholder="Minimal 8 karakter (huruf & angka)"
                autocomplete="new-password"
                :required="true" />

            <x-password-input
                name="password_confirmation"
                id="password_confirmation"
                label="Konfirmasi Kata Sandi Baru"
                placeholder="Ulangi kata sandi baru"
                autocomplete="new-password"
                :required="true" />

            <div class="d-grid">
                <button type="submit" class="btn btn-primary fw-semibold py-2" data-loading-text="Menyimpan kata sandi...">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    <span>Simpan Kata Sandi Baru</span>
                </button>
            </div>
        </form>
    @endif
@endsection
