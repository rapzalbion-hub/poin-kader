@extends('layouts.app')

@section('title', 'Detail Pengurus — ' . $pengurus->name)
@section('topbar_title', 'Detail Pengurus')

@section('content')
    @php
        $member = $pengurus->member;
        $initial = mb_strtoupper(mb_substr($pengurus->name, 0, 1));
    @endphp

    <x-page-header
        :title="$pengurus->name"
        :subtitle="'Akun Pengurus • @' . $pengurus->username"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
            ['label' => 'Manajemen Pengurus', 'url' => route('admin.pengurus.index')],
            ['label' => $pengurus->name],
        ]">
        <x-slot:actions>
            <a href="{{ route('admin.pengurus.index') }}" class="btn btn-light">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Daftar Pengurus</span>
            </a>
            <a href="{{ route('admin.pengurus.edit', $pengurus) }}" class="btn btn-primary">
                <i class="bi bi-pencil" aria-hidden="true"></i>
                <span>Ubah Data</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    {{-- Ringkasan Statistik Pengurus --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-lg-4">
            <x-stat-card
                icon="bi-coin"
                label="Total Poin"
                :value="number_format($activitySummary['total_points'], 0, ',', '.')"
                description="Akumulasi poin tercatat"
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
                :value="$pengurus->last_login_at ? $pengurus->last_login_at->format('d/m/Y H:i') : 'Belum pernah'"
                description="Waktu masuk terakhir ke sistem"
                color="info" />
        </div>
    </div>

    <div class="row g-4">
        {{-- Informasi Akun & Profil --}}
        <div class="col-12 col-lg-7">
            <x-card title="Informasi Akun & Kepengurusan" icon="bi-person-badge">
                <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                    @if ($member?->photo_path)
                        <img src="{{ asset('storage/' . $member->photo_path) }}"
                             alt="Foto {{ $pengurus->name }}"
                             class="rounded-circle border object-fit-cover"
                             style="width: 68px; height: 68px;">
                    @else
                        <div class="pk-user-avatar" style="width: 68px; height: 68px; font-size: 1.5rem;">
                            {{ $initial }}
                        </div>
                    @endif
                    <div>
                        <h2 class="h5 fw-bold mb-1">{{ $pengurus->name }}</h2>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            @if ($pengurus->is_active)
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
                        message="Akun ini belum memiliki baris profil kepengurusan (members). Klik 'Ubah Data' untuk melengkapi jabatan dan organisasi."
                        :dismissible="false" />
                @endif

                <dl class="row mb-0 small gy-2">
                    <dt class="col-sm-4 text-muted">Username</dt>
                    <dd class="col-sm-8 fw-semibold">&#64;{{ $pengurus->username }}</dd>

                    <dt class="col-sm-4 text-muted">Peran Sistem</dt>
                    <dd class="col-sm-8">{{ $pengurus->role->label() }}</dd>

                    <dt class="col-sm-4 text-muted">Jabatan</dt>
                    <dd class="col-sm-8 fw-semibold">{{ $member?->position ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Organisasi</dt>
                    <dd class="col-sm-8">{{ $member?->organization ? $member->organization->label() . ' (' . $member->organization->fullName() . ')' : '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Jenis Kelamin</dt>
                    <dd class="col-sm-8">{{ $member?->gender?->label() ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Alamat Email</dt>
                    <dd class="col-sm-8">{{ $pengurus->email ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Nomor HP</dt>
                    <dd class="col-sm-8">{{ $pengurus->phone ?? '-' }}</dd>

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
                    @if ($pengurus->is_active)
                        Akun ini sedang <strong>Aktif</strong> dan dapat masuk ke dashboard pengurus. Jika dinonaktifkan, sesi login yang sedang berjalan akan langsung dihentikan.
                    @else
                        Akun ini sedang <strong>Nonaktif</strong> dan tidak dapat masuk ke sistem sampai diaktifkan kembali.
                    @endif
                </p>

                <form method="POST"
                      action="{{ route('admin.pengurus.toggle-status', $pengurus) }}"
                      data-confirm="{{ $pengurus->is_active ? "Apakah Anda yakin ingin menonaktifkan akun pengurus {$pengurus->name}?" : "Apakah Anda yakin ingin mengaktifkan kembali akun pengurus {$pengurus->name}?" }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="btn w-100 {{ $pengurus->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                            data-loading-text="Memperbarui status...">
                        <i class="bi {{ $pengurus->is_active ? 'bi-person-slash' : 'bi-person-check' }}" aria-hidden="true"></i>
                        <span>{{ $pengurus->is_active ? 'Nonaktifkan Akun Pengurus' : 'Aktifkan Akun Pengurus' }}</span>
                    </button>
                </form>
            </x-card>

            <x-card title="Atur Ulang Kata Sandi" icon="bi-key">
                <p class="text-muted small mb-3">
                    Tetapkan kata sandi baru untuk pengurus ini. Gunakan tombol <strong>Buat Acak</strong> untuk menghasilkan kata sandi kuat yang dapat langsung Anda salin.
                </p>

                <form method="POST"
                      action="{{ route('admin.pengurus.reset-password', $pengurus) }}"
                      data-confirm="Atur ulang kata sandi untuk pengurus {{ $pengurus->name }}? Sesi login pengurus ini di perangkat lain akan dikeluarkan."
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
