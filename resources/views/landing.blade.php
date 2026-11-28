@extends('layouts.public')

@section('content')
    {{-- Hero Section --}}
    <section id="beranda" class="pk-hero-section">
        <div class="container">
            <div class="row align-items-center gy-4">
                <div class="col-12 col-lg-6">
                    <div class="pk-hero-badge">
                        <i class="bi bi-patch-check-fill" aria-hidden="true"></i>
                        <span>IPNU &amp; IPPNU Ranting Nglarangan, Kec. Kanor</span>
                    </div>

                    <h1 class="display-5 fw-bold mb-2" style="color: var(--pk-heading);">
                        {{ config('app.name') }}
                    </h1>
                    <h2 class="h5 fw-semibold mb-3" style="color: var(--pk-primary);">
                        Sistem Apresiasi dan Monitoring Aktivitas Kader IPNU &amp; IPPNU
                    </h2>
                    <p class="lead text-muted mb-4" style="font-size: 1.05rem;">
                        Mencatat Aktivitas, Mengapresiasi Kontribusi, Membangun Kader yang Aktif.
                    </p>

                    <div class="d-flex flex-wrap gap-3">
                        @auth
                            <a href="{{ \App\Services\AuthService::dashboardRouteForRole(auth()->user()->role) }}"
                               class="btn btn-primary px-4 py-2 fw-semibold">
                                <i class="bi bi-speedometer2" aria-hidden="true"></i>
                                <span>Buka Dashboard</span>
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-primary px-4 py-2 fw-semibold">
                                <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                                <span>Masuk Sekarang</span>
                            </a>
                        @endauth

                        <a href="#tentang" class="btn btn-outline-primary px-4 py-2 fw-semibold">
                            <span>Pelajari Lebih Lanjut</span>
                            <i class="bi bi-arrow-down-short fs-5" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>

                <div class="col-12 col-lg-6">
                    <div class="pk-hero-illustration-box text-center">
                        <div class="d-flex align-items-center justify-content-center gap-3 mb-3">
                            <img src="{{ asset('images/logo/ranting-nglarangan.png') }}"
                                 alt="Logo Resmi IPNU dan IPPNU Ranting Nglarangan"
                                 style="max-height: 76px; width: auto;">
                        </div>
                        {{-- Slot Gambar Hero yang Mudah Diganti di public/images/landing/ --}}
                        <img src="{{ asset('images/landing/hero-illustration.svg') }}"
                             alt="Ilustrasi Sistem Apresiasi dan Monitoring Aktivitas Kader POIN KADER"
                             class="img-fluid rounded-3"
                             style="max-height: 290px;">
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Tentang Section --}}
    <section id="tentang" class="py-5">
        <div class="container py-lg-3">
            <div class="row justify-content-center text-center mb-4">
                <div class="col-12 col-lg-8">
                    <span class="pk-badge pk-badge-primary mb-2">Tentang Sistem</span>
                    <h2 class="h3 fw-bold mb-3">Transparansi dan Apresiasi Keaktifan Kader</h2>
                    <p class="text-muted mb-0">
                        <strong>POIN KADER</strong> dirancang khusus untuk mendukung tata kelola kegiatan dan pembinaan kader
                        <strong>IPNU &amp; IPPNU Ranting Nglarangan, Kec. Kanor</strong>. Setiap kehadiran, kepanitiaan, dan
                        kontribusi kader tercatat secara terstruktur dan mendapatkan apresiasi poin yang terukur.
                    </p>
                </div>
            </div>

            <div class="row g-3 justify-content-center">
                <div class="col-12 col-md-4">
                    <div class="card h-100 border-0 shadow-sm p-3">
                        <div class="d-flex align-items-start gap-3">
                            <div class="pk-badge pk-badge-primary p-2 rounded-3">
                                <i class="bi bi-journal-check fs-4" aria-hidden="true"></i>
                            </div>
                            <div>
                                <h3 class="h6 fw-bold mb-1">Pencatatan Tertib</h3>
                                <p class="text-muted small mb-0">Seluruh jadwal kegiatan dan presensi kader terdokumentasi rapi per periode kepengurusan.</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card h-100 border-0 shadow-sm p-3">
                        <div class="d-flex align-items-start gap-3">
                            <div class="pk-badge pk-badge-success p-2 rounded-3">
                                <i class="bi bi-shield-check fs-4" aria-hidden="true"></i>
                            </div>
                            <div>
                                <h3 class="h6 fw-bold mb-1">Terverifikasi Pengurus</h3>
                                <p class="text-muted small mb-0">Poin diberikan setelah kehadiran diverifikasi oleh pengurus untuk menjaga keakuratan data.</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card h-100 border-0 shadow-sm p-3">
                        <div class="d-flex align-items-start gap-3">
                            <div class="pk-badge pk-badge-warning p-2 rounded-3">
                                <i class="bi bi-stars fs-4" aria-hidden="true"></i>
                            </div>
                            <div>
                                <h3 class="h6 fw-bold mb-1">Motivasi Berkelanjutan</h3>
                                <p class="text-muted small mb-0">Badge penghargaan dan papan peringkat mendorong semangat berkhidmat di organisasi.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 6 Fitur Utama Section --}}
    <section id="fitur" class="py-5 bg-white border-top border-bottom">
        <div class="container py-lg-3">
            <div class="text-center mb-5">
                <span class="pk-badge pk-badge-primary mb-2">Fitur Unggulan</span>
                <h2 class="h3 fw-bold mb-2">6 Fitur Utama POIN KADER</h2>
                <p class="text-muted mb-0">Dirancang sesuai kebutuhan operasional pengurus dan anggota di tingkat ranting.</p>
            </div>

            <div class="row g-4">
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="pk-feature-card">
                        <div class="pk-feature-icon" aria-hidden="true">
                            <i class="bi bi-qr-code-scan"></i>
                        </div>
                        <h3 class="h6 fw-bold mb-2">Presensi QR Code</h3>
                        <p class="text-muted small mb-0">
                            Kehadiran kegiatan dicatat cepat melalui pemindaian QR Code sesi kegiatan atau input kode sesi manual.
                        </p>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <div class="pk-feature-card">
                        <div class="pk-feature-icon" aria-hidden="true">
                            <i class="bi bi-coin"></i>
                        </div>
                        <h3 class="h6 fw-bold mb-2">Sistem Poin</h3>
                        <p class="text-muted small mb-0">
                            Perhitungan poin otomatis berdasarkan kategori kegiatan dan peran partisipasi (Peserta, Panitia, atau Pemateri).
                        </p>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <div class="pk-feature-card">
                        <div class="pk-feature-icon" aria-hidden="true">
                            <i class="bi bi-trophy-fill"></i>
                        </div>
                        <h3 class="h6 fw-bold mb-2">Leaderboard</h3>
                        <p class="text-muted small mb-0">
                            Papan peringkat apresiasi keaktifan kader IPNU &amp; IPPNU yang dapat dipantau secara bulanan maupun per periode.
                        </p>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <div class="pk-feature-card">
                        <div class="pk-feature-icon" aria-hidden="true">
                            <i class="bi bi-award-fill"></i>
                        </div>
                        <h3 class="h6 fw-bold mb-2">Badge dan Penghargaan</h3>
                        <p class="text-muted small mb-0">
                            Lencana apresiasi digital bagi kader yang mencapai tonggak keaktifan, kedisiplinan, dan kontribusi organisasi.
                        </p>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <div class="pk-feature-card">
                        <div class="pk-feature-icon" aria-hidden="true">
                            <i class="bi bi-activity"></i>
                        </div>
                        <h3 class="h6 fw-bold mb-2">Monitoring Aktivitas</h3>
                        <p class="text-muted small mb-0">
                            Pemantauan riwayat kehadiran kegiatan dan perkembangan poin masing-masing kader secara transparan.
                        </p>
                    </div>
                </div>

                <div class="col-12 col-md-6 col-lg-4">
                    <div class="pk-feature-card">
                        <div class="pk-feature-icon" aria-hidden="true">
                            <i class="bi bi-file-earmark-bar-graph-fill"></i>
                        </div>
                        <h3 class="h6 fw-bold mb-2">Laporan Organisasi</h3>
                        <p class="text-muted small mb-0">
                            Rekapitulasi data kegiatan, tingkat partisipasi anggota, dan laporan pertanggungjawaban keaktifan ranting.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Panduan / Cara Kerja (5 Langkah) & Manfaat --}}
    <section id="panduan" class="py-5">
        <div class="container py-lg-3">
            <div class="text-center mb-5">
                <span class="pk-badge pk-badge-primary mb-2">Panduan Alur</span>
                <h2 class="h3 fw-bold mb-2">Cara Kerja dalam 5 Langkah</h2>
                <p class="text-muted mb-0">Alur sederhana dari pelaksanaan kegiatan hingga poin tercatat di akun kader.</p>
            </div>

            <div class="row g-3 row-cols-1 row-cols-md-3 row-cols-lg-5 mb-5">
                <div class="col">
                    <div class="pk-step-card">
                        <div class="pk-step-number">1</div>
                        <h3 class="h6 fw-bold mb-1">Buat Kegiatan</h3>
                        <p class="text-muted small mb-0">Pengurus menjadwalkan kegiatan beserta kategori dan sasaran organisasi (IPNU/IPPNU/Gabungan).</p>
                    </div>
                </div>
                <div class="col">
                    <div class="pk-step-card">
                        <div class="pk-step-number">2</div>
                        <h3 class="h6 fw-bold mb-1">Buka Sesi QR</h3>
                        <p class="text-muted small mb-0">Saat kegiatan berlangsung, pengurus membuka sesi presensi QR Code beserta kode manual.</p>
                    </div>
                </div>
                <div class="col">
                    <div class="pk-step-card">
                        <div class="pk-step-number">3</div>
                        <h3 class="h6 fw-bold mb-1">Anggota Scan</h3>
                        <p class="text-muted small mb-0">Anggota yang hadir melakukan scan QR Code atau memasukkan kode presensi melalui akunnya.</p>
                    </div>
                </div>
                <div class="col">
                    <div class="pk-step-card">
                        <div class="pk-step-number">4</div>
                        <h3 class="h6 fw-bold mb-1">Verifikasi Pengurus</h3>
                        <p class="text-muted small mb-0">Pengurus memeriksa dan menyetujui daftar hadir untuk memastikan keabsahan partisipasi.</p>
                    </div>
                </div>
                <div class="col">
                    <div class="pk-step-card">
                        <div class="pk-step-number">5</div>
                        <h3 class="h6 fw-bold mb-1">Poin Masuk Otomatis</h3>
                        <p class="text-muted small mb-0">Begitu disetujui, poin otomatis tercatat ke buku besar poin kader dan memperbarui peringkat.</p>
                    </div>
                </div>
            </div>

            {{-- Bagian Manfaat --}}
            <div class="card border-0 shadow-sm p-4 p-lg-5 bg-white">
                <div class="row align-items-center gy-4">
                    <div class="col-12 col-lg-7">
                        <span class="pk-badge pk-badge-primary mb-2">Manfaat Organisasi</span>
                        <h2 class="h4 fw-bold mb-3">Membangun Budaya Organisasi yang Aktif &amp; Terukur</h2>
                        <ul class="list-unstyled mb-0 d-flex flex-column gap-2 text-body small">
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-check-circle-fill text-success mt-1" aria-hidden="true"></i>
                                <span><strong>Bagi Kader (Anggota):</strong> Memiliki portofolio keaktifan pribadi yang jelas, adil, dan memotivasi untuk terus hadir berkontribusi.</span>
                            </li>
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-check-circle-fill text-success mt-1" aria-hidden="true"></i>
                                <span><strong>Bagi Pengurus Ranting:</strong> Memudahkan rekapitulasi presensi tanpa kertas yang tercecer serta mengevaluasi antusiasme tiap kegiatan.</span>
                            </li>
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-check-circle-fill text-success mt-1" aria-hidden="true"></i>
                                <span><strong>Bagi Organisasi:</strong> Menjadi dasar objektif dalam memberikan apresiasi kader teladan IPNU &amp; IPPNU Ranting Nglarangan.</span>
                            </li>
                        </ul>
                    </div>
                    <div class="col-12 col-lg-5 text-lg-end">
                        <div class="p-4 rounded-4 text-start" style="background-color: var(--pk-bg); border: 1px solid var(--pk-border);">
                            <div class="fw-bold mb-1" style="color: var(--pk-heading);">Siap Mengikuti Kegiatan?</div>
                            <p class="text-muted small mb-3">
                                Masuk menggunakan akun kader yang telah didaftarkan oleh Pengurus Ranting Nglarangan.
                            </p>
                            @auth
                                <a href="{{ \App\Services\AuthService::dashboardRouteForRole(auth()->user()->role) }}"
                                   class="btn btn-primary w-100">
                                    <i class="bi bi-speedometer2" aria-hidden="true"></i>
                                    <span>Ke Dashboard Saya</span>
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="btn btn-primary w-100">
                                    <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                                    <span>Masuk ke Akun Kader</span>
                                </a>
                            @endauth
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
