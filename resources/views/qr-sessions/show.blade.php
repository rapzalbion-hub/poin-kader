@extends('layouts.app')

@section('title', 'Tampilan Sesi QR — ' . ($session->activity?->title ?? 'Presensi'))
@section('topbar_title', 'Sesi QR Presensi')

@section('content')
    @php
        $dashboardRoute = str_starts_with($routePrefix, 'admin.') ? route('admin.dashboard') : route('pengurus.dashboard');
        $activitiesRoutePrefix = str_starts_with($routePrefix, 'admin.') ? 'admin.activities' : 'pengurus.activities';
        $activity = $session->activity;
        $isOpen = $session->isOpen();
        $isClosed = $session->closed_at !== null;
        $remainingSeconds = $isOpen ? max(0, (int) now()->diffInSeconds($session->expires_at, false)) : 0;
    @endphp

    <x-page-header
        :title="$activity?->title ?? 'Sesi QR Presensi'"
        :subtitle="($activity?->category?->name ?? 'Kegiatan') . ' • ' . ($activity?->location ?? '')"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => $dashboardRoute],
            ['label' => 'QR Presensi', 'url' => route($routePrefix . '.index')],
            ['label' => 'Sesi #' . $session->id],
        ]">
        <x-slot:actions>
            <a href="{{ route($routePrefix . '.index') }}" class="btn btn-light">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Daftar Sesi</span>
            </a>

            @if ($activity)
                <a href="{{ route($attendanceRoutePrefix . '.index', ['activity_id' => $activity->id, 'status' => 'all']) }}"
                   class="btn btn-outline-primary">
                    <i class="bi bi-patch-check" aria-hidden="true"></i>
                    <span>Verifikasi Presensi Kegiatan Ini</span>
                </a>
            @endif

            @if ($isOpen)
                <form method="POST"
                      action="{{ route($routePrefix . '.close', $session) }}"
                      class="d-inline"
                      data-confirm="Tutup sesi QR presensi untuk kegiatan '{{ $activity?->title }}' sekarang? Setelah ditutup, anggota tidak dapat lagi melakukan scan pada sesi ini.">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-danger" data-loading-text="Menutup sesi...">
                        <i class="bi bi-stop-circle-fill" aria-hidden="true"></i>
                        <span>Tutup Sesi</span>
                    </button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Statistik Presensi Kegiatan Ini --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <x-stat-card
                icon="bi-hourglass-split"
                label="Presensi Menunggu"
                :value="number_format($attendanceCounts['pending'], 0, ',', '.')"
                description="Menunggu verifikasi pengurus"
                color="warning" />
        </div>
        <div class="col-12 col-md-4">
            <x-stat-card
                icon="bi-check2-circle"
                label="Presensi Disetujui"
                :value="number_format($attendanceCounts['approved'], 0, ',', '.')"
                description="Kehadiran telah disahkan"
                color="success" />
        </div>
        <div class="col-12 col-md-4">
            <x-stat-card
                icon="bi-x-circle"
                label="Presensi Ditolak"
                :value="number_format($attendanceCounts['rejected'], 0, ',', '.')"
                description="Kehadiran tidak disetujui"
                color="danger" />
        </div>
    </div>

    <div class="row g-4 align-items-stretch">
        {{-- Panel Utama QR Code & Kode Manual --}}
        <div class="col-12 col-lg-7">
            <x-card class="h-100 text-center" bodyClass="p-4 p-lg-5">
                <div class="mb-3">
                    @if ($isOpen)
                        <span class="pk-badge pk-badge-success px-3 py-2 fs-6">
                            <i class="bi bi-broadcast" aria-hidden="true"></i>
                            <span>Sesi Sedang Terbuka</span>
                        </span>
                    @elseif ($isClosed)
                        <span class="pk-badge pk-badge-secondary px-3 py-2 fs-6">
                            <i class="bi bi-lock-fill" aria-hidden="true"></i>
                            <span>Sesi Telah Ditutup ({{ $session->closed_at->format('d/m/Y H:i') }} WIB)</span>
                        </span>
                    @else
                        <span class="pk-badge pk-badge-warning px-3 py-2 fs-6">
                            <i class="bi bi-clock-history" aria-hidden="true"></i>
                            <span>Sesi Telah Kedaluwarsa</span>
                        </span>
                    @endif
                </div>

                @if (! $displayPayload['decryption_ok'])
                    <div class="alert alert-warning text-start my-4" role="alert">
                        <div class="fw-bold mb-1">
                            <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>
                            QR tidak dapat ditampilkan, buat sesi baru
                        </div>
                        <div class="small">
                            Kunci enkripsi aplikasi tidak cocok dengan data sesi ini. Silakan tutup sesi ini (bila masih terbuka) dan buka sesi QR baru.
                        </div>
                    </div>
                @else
                    {{-- SVG QR Code Inline dari Server --}}
                    <div class="d-inline-block p-3 bg-white border rounded-4 shadow-sm my-2"
                         style="max-width: 340px; width: 100%;"
                         aria-label="QR Code Presensi">
                        {!! $displayPayload['qr_svg'] !!}
                    </div>

                    <div class="mt-3">
                        <div class="text-muted small text-uppercase fw-semibold" style="letter-spacing: 0.08em;">
                            Kode Presensi Manual
                        </div>
                        <div class="display-5 fw-bold my-1 font-monospace"
                             style="color: var(--pk-primary-dark); letter-spacing: 0.08em;">
                            {{ $displayPayload['manual_code_display'] }}
                        </div>
                        <p class="text-muted small mb-0">
                            Anggota dapat memindai QR Code di atas atau memasukkan kode 8 karakter ini di menu <strong>Scan QR</strong>.
                        </p>
                    </div>
                @endif
            </x-card>
        </div>

        {{-- Panel Samping: Hitung Mundur & Informasi Sesi --}}
        <div class="col-12 col-lg-5">
            <x-card title="Waktu & Informasi Sesi" icon="bi-stopwatch" class="h-100">
                <div class="p-4 rounded-4 text-center mb-4" style="background-color: var(--pk-bg); border: 1px solid var(--pk-border);">
                    <div class="small text-muted fw-semibold mb-1">Sisa Waktu Sesi Presensi</div>
                    @if ($isOpen)
                        <div class="display-5 fw-bold font-monospace"
                             style="color: var(--pk-primary);"
                             data-qr-countdown="{{ $remainingSeconds }}">
                            --:--
                        </div>
                        <div class="small text-muted mt-1">
                            Berakhir pada <strong>{{ $session->expires_at->format('H:i:s') }} WIB</strong>
                        </div>
                    @else
                        <div class="h3 fw-bold text-muted my-2">00:00</div>
                        <div class="small text-muted">Sesi sudah tidak menerima presensi baru</div>
                    @endif
                </div>

                <dl class="row small gy-2 mb-4">
                    <dt class="col-sm-5 text-muted">Nama Kegiatan</dt>
                    <dd class="col-sm-7 fw-semibold">
                        @if ($activity)
                            <a href="{{ route($activitiesRoutePrefix . '.show', $activity) }}" class="text-decoration-none text-dark">
                                {{ $activity->title }}
                            </a>
                        @else
                            -
                        @endif
                    </dd>

                    <dt class="col-sm-5 text-muted">Kategori</dt>
                    <dd class="col-sm-7">{{ $activity?->category?->name ?? '-' }}</dd>

                    <dt class="col-sm-5 text-muted">Sasaran</dt>
                    <dd class="col-sm-7">
                        @if ($activity?->target_organization)
                            <x-status-badge :status="$activity->target_organization" color="info" />
                        @else
                            -
                        @endif
                    </dd>

                    <dt class="col-sm-5 text-muted">Waktu Dibuka</dt>
                    <dd class="col-sm-7">{{ $session->opens_at?->format('d-m-Y H:i:s') }} WIB</dd>

                    <dt class="col-sm-5 text-muted">Waktu Berakhir</dt>
                    <dd class="col-sm-7">{{ $session->expires_at?->format('d-m-Y H:i:s') }} WIB</dd>

                    <dt class="col-sm-5 text-muted">Dibuka Oleh</dt>
                    <dd class="col-sm-7">{{ $session->creator?->name ?? '-' }}</dd>
                </dl>

                @if ($activity)
                    <div class="d-grid gap-2">
                        <a href="{{ route($attendanceRoutePrefix . '.index', ['activity_id' => $activity->id, 'status' => 'pending']) }}"
                           class="btn btn-outline-primary">
                            <i class="bi bi-list-check" aria-hidden="true"></i>
                            <span>Lihat Antrean Verifikasi ({{ $attendanceCounts['pending'] }} Menunggu)</span>
                        </a>
                    </div>
                @endif
            </x-card>
        </div>
    </div>
@endsection
