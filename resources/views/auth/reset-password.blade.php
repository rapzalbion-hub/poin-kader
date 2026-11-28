@extends('layouts.auth')

@section('title', 'Atur Ulang Kata Sandi')

@section('content')
    <h2 class="h5 fw-bold mb-1">Atur Ulang Kata Sandi</h2>
    <p class="text-muted small mb-3">
        Masukkan kata sandi baru minimal 8 karakter yang mengandung kombinasi huruf dan angka.
    </p>

    @if (! $mailerReady)
        <div class="alert alert-warning small" role="alert">
            Layanan pengiriman email belum dikonfigurasi. Silakan hubungi Admin Utama atau Pengurus.
        </div>
    @else
        @if ($errors->any())
            <div class="alert alert-danger small py-2" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="mb-3">
                <label for="email" class="form-label small fw-semibold">Alamat Email</label>
                <input type="email"
                       id="email"
                       name="email"
                       value="{{ old('email', $email) }}"
                       class="form-control @error('email') is-invalid @enderror"
                       autocomplete="email"
                       required>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label small fw-semibold">Kata Sandi Baru</label>
                <div class="input-group">
                    <input type="password"
                           id="password"
                           name="password"
                           class="form-control @error('password') is-invalid @enderror"
                           placeholder="Minimal 8 karakter (huruf & angka)"
                           autocomplete="new-password"
                           required>
                    <button type="button"
                            class="btn btn-outline-secondary"
                            id="toggleNewPasswordBtn"
                            aria-label="Tampilkan atau sembunyikan kata sandi">
                        <i class="bi bi-eye" id="toggleNewPasswordIcon"></i>
                    </button>
                </div>
            </div>

            <div class="mb-3">
                <label for="password_confirmation" class="form-label small fw-semibold">Konfirmasi Kata Sandi Baru</label>
                <input type="password"
                       id="password_confirmation"
                       name="password_confirmation"
                       class="form-control"
                       placeholder="Ulangi kata sandi baru"
                       autocomplete="new-password"
                       required>
            </div>

            <div class="d-grid">
                <button type="submit" class="btn btn-primary fw-semibold py-2" data-loading-text="Menyimpan kata sandi...">
                    <i class="bi bi-check2-circle me-1"></i> Simpan Kata Sandi Baru
                </button>
            </div>
        </form>
    @endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggleBtn = document.getElementById('toggleNewPasswordBtn');
    const passwordInput = document.getElementById('password');
    const toggleIcon = document.getElementById('toggleNewPasswordIcon');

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
