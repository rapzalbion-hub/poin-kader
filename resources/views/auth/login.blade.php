@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <h2 class="h5 fw-bold mb-1">Masuk ke Akun Anda</h2>
    <p class="text-muted small mb-4">Gunakan username atau alamat email yang terdaftar.</p>

    @if (session('status'))
        <div class="alert alert-success small py-2" role="alert">
            <i class="bi bi-check-circle-fill me-1"></i> {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger small py-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="identity" class="form-label small fw-semibold">Username atau Email</label>
            <div class="input-group">
                <span class="input-group-text bg-light text-muted">
                    <i class="bi bi-person"></i>
                </span>
                <input type="text"
                       id="identity"
                       name="identity"
                       value="{{ old('identity') }}"
                       class="form-control @error('identity') is-invalid @enderror"
                       placeholder="Masukkan username atau email"
                       autocomplete="username"
                       autofocus
                       required>
            </div>
        </div>

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <label for="password" class="form-label small fw-semibold mb-1">Kata Sandi</label>
                <a href="{{ route('password.request') }}" class="small text-decoration-none" style="color: var(--pk-primary);">
                    Lupa kata sandi?
                </a>
            </div>
            <div class="input-group">
                <span class="input-group-text bg-light text-muted">
                    <i class="bi bi-lock"></i>
                </span>
                <input type="password"
                       id="password"
                       name="password"
                       class="form-control @error('password') is-invalid @enderror"
                       placeholder="Masukkan kata sandi"
                       autocomplete="current-password"
                       required>
                <button type="button"
                        class="btn btn-outline-secondary"
                        id="togglePasswordBtn"
                        aria-label="Tampilkan atau sembunyikan kata sandi"
                        title="Tampilkan/Sembunyikan Kata Sandi">
                    <i class="bi bi-eye" id="togglePasswordIcon"></i>
                </button>
            </div>
        </div>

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
                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
            </button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggleBtn = document.getElementById('togglePasswordBtn');
    const passwordInput = document.getElementById('password');
    const toggleIcon = document.getElementById('togglePasswordIcon');

    if (toggleBtn && passwordInput && toggleIcon) {
        toggleBtn.addEventListener('click', function () {
            const isPassword = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
            toggleIcon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    }
});
</script>
@endpush
