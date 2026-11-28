@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <h2 class="h5 fw-bold mb-1">Selamat Datang di POIN KADER</h2>
    <p class="text-muted small mb-4">Masuk menggunakan username atau alamat email akun Anda.</p>

    <x-alert />

    @if ($errors->any())
        <x-alert type="danger" :message="$errors->first()" :dismissible="false" />
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" novalidate>
        @csrf

        <x-form-input
            name="identity"
            label="Username atau Email"
            icon="bi-person"
            placeholder="Masukkan username atau email"
            autocomplete="username"
            autofocus
            :required="true" />

        <x-password-input
            name="password"
            label="Kata Sandi"
            placeholder="Masukkan kata sandi"
            autocomplete="current-password"
            :required="true">
            <x-slot:labelRight>
                <a href="{{ route('password.request') }}" class="small text-decoration-none" style="color: var(--pk-primary);">
                    Lupa password?
                </a>
            </x-slot:labelRight>
        </x-password-input>

        <div class="mb-3 form-check">
            <input type="checkbox"
                   class="form-check-input"
                   id="remember"
                   name="remember"
                   value="1"
                   @checked(old('remember'))>
            <label class="form-check-label small" for="remember">
                Ingat saya di perangkat ini
            </label>
        </div>

        <div class="d-grid">
            <button type="submit" class="btn btn-primary fw-semibold py-2" data-loading-text="Memproses masuk...">
                <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                <span>Masuk</span>
            </button>
        </div>
    </form>
@endsection
