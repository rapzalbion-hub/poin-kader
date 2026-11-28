<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Uji Lingkungan &amp; Galeri Komponen (Dev) — {{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="py-4">
    <div class="container">
        <x-page-header
            title="Galeri Komponen & Uji Lingkungan (Local Dev)"
            subtitle="Halaman khusus pengembangan untuk memeriksa lingkungan Tahap 1 dan seluruh komponen Blade Tahap 4."
            :breadcrumbs="[
                ['label' => 'Beranda', 'url' => url('/')],
                ['label' => 'Dev Komponen'],
            ]">
            <x-slot:actions>
                <a href="{{ url('/') }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-house-door" aria-hidden="true"></i>
                    <span>Halaman Landing</span>
                </a>
                <a href="{{ route('login') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                    <span>Halaman Login</span>
                </a>
            </x-slot:actions>
        </x-page-header>

        {{-- 1. Kartu Uji Lingkungan Tahap 1 --}}
        <x-card title="Tahap 1: Uji Lingkungan & Palet Warna" icon="bi-check-circle-fill" class="mb-4">
            <div class="row gy-3 align-items-center">
                <div class="col-12 col-md-6">
                    <ul class="mb-0 small">
                        <li>Laravel: <strong>{{ app()->version() }}</strong></li>
                        <li>PHP: <strong>{{ PHP_VERSION }}</strong></li>
                        <li>Locale: <strong>{{ app()->getLocale() }}</strong></li>
                        <li>Zona waktu: <strong>{{ config('app.timezone') }}</strong></li>
                        <li>Waktu sekarang: <strong>{{ now()->format('d-m-Y H:i') }}</strong></li>
                    </ul>
                </div>
                <div class="col-12 col-md-6">
                    <div class="row g-2">
                        <div class="col"><div class="pk-swatch" style="background:#047857"></div><small class="d-block mt-1">Primary</small></div>
                        <div class="col"><div class="pk-swatch" style="background:#065F46"></div><small class="d-block mt-1">Dark</small></div>
                        <div class="col"><div class="pk-swatch" style="background:#10B981"></div><small class="d-block mt-1">Accent</small></div>
                        <div class="col"><div class="pk-swatch" style="background:#D1FAE5"></div><small class="d-block mt-1">Light</small></div>
                    </div>
                </div>
            </div>
        </x-card>

        {{-- 2. Varian x-logo --}}
        <x-card title="Komponen: x-logo" icon="bi-image" class="mb-4">
            <div class="row g-3 align-items-center">
                <div class="col-12 col-md-4 text-center">
                    <div class="small text-muted mb-2">Default</div>
                    <x-logo max-width="140px" />
                </div>
                <div class="col-12 col-md-4">
                    <div class="small text-muted mb-2">Compact (Navbar)</div>
                    <x-logo variant="compact" />
                </div>
                <div class="col-12 col-md-4">
                    <div class="small text-muted mb-2">Capsule (Di latar sidebar gelap)</div>
                    <div class="p-3 rounded-3" style="background-color: #065F46;">
                        <x-logo variant="capsule" />
                    </div>
                </div>
            </div>
        </x-card>

        {{-- 3. x-stat-card --}}
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-lg-3">
                <x-stat-card icon="bi-people-fill" label="Contoh Stat Primary" value="0" description="Keterangan stat card" color="primary" />
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <x-stat-card icon="bi-check2-circle" label="Contoh Stat Success" value="0" description="Keterangan stat card" color="success" />
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <x-stat-card icon="bi-hourglass-split" label="Contoh Stat Warning" value="0" description="Keterangan stat card" color="warning" />
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <x-stat-card icon="bi-coin" label="Contoh Stat Info" value="0" description="Keterangan stat card" color="info" />
            </div>
        </div>

        {{-- 4. x-status-badge & x-alert --}}
        <div class="row g-4 mb-4">
            <div class="col-12 col-lg-6">
                <x-card title="Komponen: x-status-badge (Enum)" icon="bi-tags">
                    <div class="mb-2 small fw-semibold text-muted">ActivityStatus</div>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        @foreach (\App\Enums\ActivityStatus::cases() as $status)
                            <x-status-badge :status="$status" />
                        @endforeach
                    </div>

                    <div class="mb-2 small fw-semibold text-muted">AttendanceStatus</div>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        @foreach (\App\Enums\AttendanceStatus::cases() as $status)
                            <x-status-badge :status="$status" />
                        @endforeach
                    </div>

                    <div class="mb-2 small fw-semibold text-muted">PointTransactionType &amp; UserRole (Tanpa method color())</div>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach (\App\Enums\PointTransactionType::cases() as $type)
                            <x-status-badge :status="$type" />
                        @endforeach
                        @foreach (\App\Enums\UserRole::cases() as $role)
                            <x-status-badge :status="$role" />
                        @endforeach
                    </div>
                </x-card>
            </div>

            <div class="col-12 col-lg-6">
                <x-card title="Komponen: x-alert" icon="bi-bell">
                    <x-alert type="info" message="Contoh peringatan informasi (tidak auto-dismiss)." :dismissible="false" />
                    <x-alert type="warning" message="Contoh peringatan perhatian (tidak auto-dismiss)." :dismissible="false" />
                    <x-alert type="danger" message="Contoh peringatan kesalahan (tidak auto-dismiss)." :dismissible="false" class="mb-0" />
                </x-card>
            </div>
        </div>

        {{-- 5. x-form-input, x-password-input, x-confirm-modal, x-empty-state --}}
        <div class="row g-4">
            <div class="col-12 col-lg-6">
                <x-card title="Komponen Form & Modal Konfirmasi" icon="bi-ui-checks">
                    <form method="GET" action="{{ url('/dev/komponen') }}" data-confirm="Apakah Anda yakin ingin mengirim form uji ini?">
                        <x-form-input
                            name="contoh_input"
                            label="Contoh Input Teks"
                            icon="bi-person"
                            placeholder="Ketik sesuatu..."
                            helper="Teks bantuan di bawah input." />

                        <x-password-input
                            name="contoh_password"
                            label="Contoh Input Kata Sandi"
                            placeholder="Klik ikon mata di kanan" />

                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary" data-loading-text="Menguji...">
                                <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                <span>Uji Confirm Modal &amp; Loading</span>
                            </button>
                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#ujiModal">
                                <i class="bi bi-window" aria-hidden="true"></i>
                                <span>Uji Modal Bootstrap</span>
                            </button>
                        </div>
                    </form>
                </x-card>
            </div>

            <div class="col-12 col-lg-6">
                <x-card title="Komponen: x-empty-state" icon="bi-inbox">
                    <x-empty-state
                        icon="bi-calendar-x"
                        title="Belum Ada Kegiatan Terjadwal"
                        message="Komponen ini ditampilkan ketika tabel atau daftar masih kosong.">
                        <a href="{{ url('/') }}" class="btn btn-outline-primary btn-sm">Contoh Tombol Aksi</a>
                    </x-empty-state>
                </x-card>
            </div>
        </div>
    </div>

    <div class="modal fade" id="ujiModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body text-center py-4">
                    <i class="bi bi-emoji-smile fs-1 text-success" aria-hidden="true"></i>
                    <p class="mt-2 mb-0">JavaScript Bootstrap berfungsi dengan baik.</p>
                </div>
            </div>
        </div>
    </div>

    <x-confirm-modal />
</body>
</html>
