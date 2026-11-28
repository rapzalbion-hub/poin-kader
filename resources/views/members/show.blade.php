@extends('layouts.app')

@section('title', 'Detail Anggota — ' . $memberUser->name)
@section('topbar_title', 'Detail Anggota')

@section('content')
    @php
        $dashboardRoute = str_starts_with($routePrefix, 'admin.') ? route('admin.dashboard') : route('pengurus.dashboard');
        $member = $memberUser->member;
        $initial = mb_strtoupper(mb_substr($memberUser->name, 0, 1));
    @endphp

    <x-page-header
        :title="$memberUser->name"
        :subtitle="'Akun Anggota • @' . $memberUser->username"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => $dashboardRoute],
            ['label' => 'Data Anggota', 'url' => route($routePrefix . '.index')],
            ['label' => $memberUser->name],
        ]">
        <x-slot:actions>
            <a href="{{ route($routePrefix . '.index') }}" class="btn btn-light">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Daftar Anggota</span>
            </a>
            <a href="{{ route($routePrefix . '.edit', $memberUser) }}" class="btn btn-primary">
                <i class="bi bi-pencil" aria-hidden="true"></i>
                <span>Ubah Data</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    {{-- Ringkasan Statistik Anggota --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-lg-4">
            <x-stat-card
                icon="bi-coin"
                label="Total Poin"
                :value="number_format($activitySummary['total_points'], 0, ',', '.')"
                description="Akumulasi poin keaktifan kader"
                color="success" />
        </div>
        <div class="col-12 col-sm-6 col-lg-4">
            <x-stat-card
                icon="bi-patch-check-fill"
                label="Presensi Disetujui"
                :value="number_format($activitySummary['approved_attendances'], 0, ',', '.')"
                description="Kehadiran kegiatan terverifikasi"
                color="primary" />
        </div>
        <div class="col-12 col-lg-4">
            <x-stat-card
                icon="bi-clock-history"
                label="Login Terakhir"
                :value="$memberUser->last_login_at ? $memberUser->last_login_at->format('d/m/Y H:i') : 'Belum pernah'"
                description="Waktu masuk terakhir ke sistem"
                color="info" />
        </div>
    </div>

    <div class="row g-4">
        {{-- Informasi Akun & Profil Anggota --}}
        <div class="col-12 col-lg-7">
            <x-card title="Informasi Akun & Profil Keanggotaan" icon="bi-person-vcard">
                <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                    @if ($member?->photo_path)
                        <img src="{{ asset('storage/' . $member->photo_path) }}"
                             alt="Foto {{ $memberUser->name }}"
                             class="rounded-circle border object-fit-cover"
                             style="width: 68px; height: 68px;">
                    @else
                        <div class="pk-user-avatar" style="width: 68px; height: 68px; font-size: 1.5rem;">
                            {{ $initial }}
                        </div>
                    @endif
                    <div>
                        <h2 class="h5 fw-bold mb-1">{{ $memberUser->name }}</h2>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            @if ($memberUser->is_active)
                                <span class="pk-badge pk-badge-success">Status: Aktif</span>
                            @else
                                <span class="pk-badge pk-badge-danger">Status: Nonaktif</span>
                            @endif

                            @if ($member?->organization)
                                <x-status-badge :status="$member->organization" color="primary" />
                            @endif
                        </div>
                    </div>
                </div>

                @if ($member === null)
                    <x-alert
                        type="warning"
                        message="Akun ini belum memiliki baris profil keanggotaan (members). Klik 'Ubah Data' untuk melengkapi data keanggotaan."
                        :dismissible="false" />
                @endif

                <dl class="row mb-0 small gy-2">
                    <dt class="col-sm-4 text-muted">Username</dt>
                    <dd class="col-sm-8 fw-semibold">&#64;{{ $memberUser->username }}</dd>

                    <dt class="col-sm-4 text-muted">Nomor Induk Anggota (NIA)</dt>
                    <dd class="col-sm-8 fw-semibold">{{ $member?->nia ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Organisasi</dt>
                    <dd class="col-sm-8">{{ $member?->organization ? $member->organization->label() . ' (' . $member->organization->fullName() . ')' : '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Jenis Kelamin</dt>
                    <dd class="col-sm-8">{{ $member?->gender?->label() ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Alamat Email</dt>
                    <dd class="col-sm-8">{{ $memberUser->email ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Nomor HP</dt>
                    <dd class="col-sm-8">{{ $memberUser->phone ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Tanggal Bergabung</dt>
                    <dd class="col-sm-8">{{ $member?->join_date?->format('d-m-Y') ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Alamat</dt>
                    <dd class="col-sm-8">{{ $member?->address ?? '-' }}</dd>
                </dl>
            </x-card>
        </div>

        {{-- Panel Status & Atur Ulang Kata Sandi --}}
        <div class="col-12 col-lg-5">
            <x-card title="Status Akses Akun" icon="bi-shield-check" class="mb-4">
                <p class="text-muted small mb-3">
                    @if ($memberUser->is_active)
                        Akun ini sedang <strong>Aktif</strong> dan dapat digunakan untuk presensi kegiatan. Jika dinonaktifkan, sesi login anggota ini akan langsung dihentikan.
                    @else
                        Akun ini sedang <strong>Nonaktif</strong> dan tidak dapat masuk ke sistem sampai diaktifkan kembali.
                    @endif
                </p>

                <form method="POST"
                      action="{{ route($routePrefix . '.toggle-status', $memberUser) }}"
                      data-confirm="{{ $memberUser->is_active ? "Apakah Anda yakin ingin menonaktifkan akun anggota {$memberUser->name}?" : "Apakah Anda yakin ingin mengaktifkan kembali akun anggota {$memberUser->name}?" }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="btn w-100 {{ $memberUser->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                            data-loading-text="Memperbarui status...">
                        <i class="bi {{ $memberUser->is_active ? 'bi-person-slash' : 'bi-person-check' }}" aria-hidden="true"></i>
                        <span>{{ $memberUser->is_active ? 'Nonaktifkan Akun Anggota' : 'Aktifkan Akun Anggota' }}</span>
                    </button>
                </form>
            </x-card>

            <x-card title="Atur Ulang Kata Sandi" icon="bi-key">
                <p class="text-muted small mb-3">
                    Tetapkan kata sandi baru untuk anggota ini. Gunakan tombol <strong>Buat Acak</strong> untuk menghasilkan kata sandi kuat yang dapat langsung Anda salin.
                </p>

                <form method="POST"
                      action="{{ route($routePrefix . '.reset-password', $memberUser) }}"
                      data-confirm="Atur ulang kata sandi untuk anggota {{ $memberUser->name }}? Sesi login anggota ini di perangkat lain akan dikeluarkan."
                      novalidate>
                    @csrf

                    <div class="d-flex justify-content-end mb-2">
                        <button type="button"
                                class="btn btn-outline-primary btn-sm"
                                data-generate-password="reset_password"
                                data-generate-password-confirm="reset_password_confirmation">
                            <i class="bi bi-magic" aria-hidden="true"></i>
                            <span>Buat Acak</span>
                        </button>
                    </div>

                    <x-password-input
                        name="password"
                        id="reset_password"
                        label="Kata Sandi Baru"
                        placeholder="Minimal 8 karakter (huruf & angka)"
                        autocomplete="new-password"
                        :required="true" />

                    <x-password-input
                        name="password_confirmation"
                        id="reset_password_confirmation"
                        label="Konfirmasi Kata Sandi Baru"
                        placeholder="Ulangi kata sandi baru"
                        autocomplete="new-password"
                        :required="true" />

                    <button type="submit" class="btn btn-primary w-100" data-loading-text="Menyimpan kata sandi...">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                        <span>Simpan Kata Sandi Baru</span>
                    </button>
                </form>
            </x-card>
        </div>
    </div>
@endsection
