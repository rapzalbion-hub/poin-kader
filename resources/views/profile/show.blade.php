@extends('layouts.app')

@section('title', 'Profil Saya')
@section('topbar_title', 'Profil Saya')

@section('content')
    @php
        use Illuminate\Support\Facades\Route;

        $initial = mb_strtoupper(mb_substr($user->name, 0, 1));
        $photoUpdateRoute = $routePrefix . '.photo.update';
        $canUploadPhoto = ! $user->isAdmin() && $member !== null && Route::has($photoUpdateRoute);
    @endphp

    <x-page-header
        title="Profil Saya"
        subtitle="Kelola informasi kontak, foto profil, dan keamanan kata sandi akun Anda." />

    <div class="row g-4">
        {{-- Kolom Kiri: Ringkasan Akun & Foto Profil --}}
        <div class="col-12 col-lg-5">
            <x-card title="Ringkasan Akun" icon="bi-person-circle" class="mb-4">
                <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                    @if ($member?->photo_path)
                        <img src="{{ asset('storage/' . $member->photo_path) }}"
                             alt="Foto {{ $user->name }}"
                             class="rounded-circle border object-fit-cover flex-shrink-0"
                             style="width: 72px; height: 72px;">
                    @else
                        <div class="pk-user-avatar" style="width: 72px; height: 72px; font-size: 1.6rem;">
                            {{ $initial }}
                        </div>
                    @endif
                    <div>
                        <h2 class="h5 fw-bold mb-1">{{ $user->name }}</h2>
                        <div class="text-muted small mb-2">&#64;{{ $user->username }}</div>
                        <div class="d-flex flex-wrap gap-1">
                            <x-status-badge :status="$user->role" color="primary" />
                            @if ($member?->organization)
                                <x-status-badge :status="$member->organization" color="success" />
                            @endif
                        </div>
                    </div>
                </div>

                @if (! $user->isAdmin() && $member === null)
                    <x-alert
                        type="warning"
                        message="Profil keanggotaan belum lengkap, hubungi pengurus."
                        :dismissible="false" />
                @endif

                <dl class="row mb-0 small gy-2">
                    <dt class="col-sm-5 text-muted">Username</dt>
                    <dd class="col-sm-7 fw-semibold">&#64;{{ $user->username }}</dd>

                    <dt class="col-sm-5 text-muted">Peran</dt>
                    <dd class="col-sm-7">{{ $user->role->label() }}</dd>

                    <dt class="col-sm-5 text-muted">Alamat Email</dt>
                    <dd class="col-sm-7">{{ $user->email ?? '-' }}</dd>

                    <dt class="col-sm-5 text-muted">Nomor HP</dt>
                    <dd class="col-sm-7">{{ $user->phone ?? '-' }}</dd>

                    @if (! $user->isAdmin() && $member !== null)
                        <dt class="col-sm-5 text-muted">Organisasi</dt>
                        <dd class="col-sm-7">{{ $member->organization?->label() ?? '-' }}</dd>

                        @if ($user->isPengurus())
                            <dt class="col-sm-5 text-muted">Jabatan</dt>
                            <dd class="col-sm-7">{{ $member->position ?? '-' }}</dd>
                        @else
                            <dt class="col-sm-5 text-muted">NIA</dt>
                            <dd class="col-sm-7">{{ $member->nia ?? '-' }}</dd>
                        @endif

                        <dt class="col-sm-5 text-muted">Jenis Kelamin</dt>
                        <dd class="col-sm-7">{{ $member->gender?->label() ?? '-' }}</dd>

                        <dt class="col-sm-5 text-muted">Tanggal Bergabung</dt>
                        <dd class="col-sm-7">{{ $member->join_date?->format('d-m-Y') ?? '-' }}</dd>
                    @endif
                </dl>
            </x-card>

            @if ($canUploadPhoto)
                <x-card title="Foto Profil" icon="bi-camera">
                    <form method="POST" action="{{ route($photoUpdateRoute) }}" enctype="multipart/form-data" novalidate>
                        @csrf

                        <div class="mb-3">
                            <label for="photo" class="form-label small fw-semibold">Unggah Foto Baru</label>
                            <input type="file"
                                   id="photo"
                                   name="photo"
                                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                   class="form-control @error('photo') is-invalid @enderror"
                                   required>
                            @error('photo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text small">
                                Format JPG, PNG, atau WebP. Maksimal 2 MB (100x100 s.d. 4000x4000 piksel).
                            </div>
                        </div>

                        <button type="submit" class="btn btn-outline-primary w-100" data-loading-text="Mengunggah foto...">
                            <i class="bi bi-upload" aria-hidden="true"></i>
                            <span>Perbarui Foto Profil</span>
                        </button>
                    </form>
                </x-card>
            @endif
        </div>

        {{-- Kolom Kanan: Ubah Data Diri & Ubah Kata Sandi --}}
        <div class="col-12 col-lg-7">
            <x-card title="Ubah Data Profil" icon="bi-pencil-square" class="mb-4">
                <form method="POST" action="{{ route($routePrefix . '.update') }}" novalidate>
                    @csrf
                    @method('PUT')

                    <x-form-input
                        name="name"
                        label="Nama Lengkap"
                        :value="$user->name"
                        :required="true" />

                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <x-form-input
                                name="email"
                                type="email"
                                label="Alamat Email (Opsional)"
                                :value="$user->email"
                                placeholder="nama@contoh.id"
                                data-original-email="{{ strtolower((string) ($user->email ?? '')) }}" />
                        </div>
                        <div class="col-12 col-sm-6">
                            <x-form-input
                                name="phone"
                                label="Nomor HP (Opsional)"
                                :value="$user->phone"
                                placeholder="081234567890" />
                        </div>
                    </div>

                    @if (! $user->isAdmin() && $member !== null)
                        <div class="mb-3">
                            <label for="address" class="form-label small fw-semibold">Alamat Lengkap (Opsional)</label>
                            <textarea id="address"
                                      name="address"
                                      rows="2"
                                      class="form-control @error('address') is-invalid @enderror"
                                      placeholder="Dusun/RT/RW, Desa Nglarangan, Kec. Kanor">{{ old('address', $member->address) }}</textarea>
                            @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @endif

                    <div id="emailPasswordConfirmBox" class="p-3 rounded-3 border bg-light mb-3 {{ $errors->has('current_password') ? '' : 'd-none' }}">
                        <x-password-input
                            name="current_password"
                            id="profile_current_password"
                            label="Konfirmasi Kata Sandi Saat Ini (Wajib untuk mengubah email)"
                            placeholder="Masukkan kata sandi Anda saat ini"
                            autocomplete="current-password" />
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary px-4" data-loading-text="Menyimpan profil...">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                            <span>Simpan Perubahan Profil</span>
                        </button>
                    </div>
                </form>
            </x-card>

            <x-card title="Ubah Kata Sandi" icon="bi-shield-lock">
                <form method="POST" action="{{ route($routePrefix . '.password.update') }}" novalidate>
                    @csrf
                    @method('PUT')

                    <x-password-input
                        name="current_password"
                        id="pwd_current_password"
                        label="Kata Sandi Saat Ini"
                        placeholder="Masukkan kata sandi saat ini"
                        autocomplete="current-password"
                        :required="true" />

                    <x-password-input
                        name="password"
                        id="pwd_new_password"
                        label="Kata Sandi Baru"
                        placeholder="Minimal 8 karakter (kombinasi huruf & angka)"
                        helper="Kata sandi baru tidak boleh sama dengan kata sandi saat ini."
                        autocomplete="new-password"
                        :required="true" />

                    <x-password-input
                        name="password_confirmation"
                        id="pwd_new_password_confirmation"
                        label="Konfirmasi Kata Sandi Baru"
                        placeholder="Ulangi kata sandi baru"
                        autocomplete="new-password"
                        :required="true" />

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary px-4" data-loading-text="Memperbarui kata sandi...">
                            <i class="bi bi-key" aria-hidden="true"></i>
                            <span>Perbarui Kata Sandi</span>
                        </button>
                    </div>
                </form>
            </x-card>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const emailInput = document.querySelector('input[name="email"][data-original-email]');
    const confirmBox = document.getElementById('emailPasswordConfirmBox');
    if (!emailInput || !confirmBox) {
        return;
    }

    const originalEmail = (emailInput.getAttribute('data-original-email') || '').trim().toLowerCase();

    function checkEmailChange() {
        const currentVal = (emailInput.value || '').trim().toLowerCase();
        if (currentVal !== originalEmail) {
            confirmBox.classList.remove('d-none');
        } else {
            confirmBox.classList.add('d-none');
        }
    }

    emailInput.addEventListener('input', checkEmailChange);
    checkEmailChange();
});
</script>
@endpush
