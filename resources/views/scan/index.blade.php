@extends('layouts.app')

@section('title', 'Scan QR Presensi')
@section('topbar_title', 'Scan QR Presensi')

@section('content')
    <x-page-header
        title="Presensi Kegiatan"
        subtitle="Pindai QR Code sesi kegiatan menggunakan kamera atau masukkan kode manual 8 karakter.">
        <x-slot:actions>
            <a href="{{ route($historyRoute) }}" class="btn btn-light">
                <i class="bi bi-clock-history" aria-hidden="true"></i>
                <span>Riwayat Presensi Saya</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($member === null)
        <x-alert
            type="warning"
            message="Profil keanggotaan belum lengkap, hubungi pengurus."
            :dismissible="false"
            class="mb-4" />
    @endif

    @if ($errors->any())
        <x-alert type="danger" :message="$errors->first()" :dismissible="false" class="mb-4" />
    @endif

    {{-- Bagian 1: Konfirmasi Presensi (Jika masuk dengan parameter ?t=TOKEN) --}}
    @if ($preview !== null)
        @if (! $preview['valid'])
            <x-alert type="danger" :message="$preview['error'] ?? 'QR atau kode tidak valid.'" :dismissible="false" class="mb-4" />
        @else
            @php
                $prevActivity = $preview['activity'];
                $existingAtt = $preview['existing_attendance'];
            @endphp
            <x-card title="Konfirmasi Kehadiran Kegiatan" icon="bi-patch-check-fill" class="mb-4 border-success">
                <div class="row align-items-center gy-3">
                    <div class="col-12 col-lg-8">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="pk-badge pk-badge-primary">
                                {{ $prevActivity?->category?->name ?? 'Kegiatan' }}
                            </span>
                            @if ($prevActivity?->target_organization)
                                <x-status-badge :status="$prevActivity->target_organization" color="info" />
                            @endif
                            <span class="pk-badge pk-badge-success">
                                <i class="bi bi-stopwatch" aria-hidden="true"></i>
                                <span>Sisa waktu: <strong data-qr-countdown="{{ $preview['remaining_seconds'] }}">--:--</strong></span>
                            </span>
                        </div>

                        <h2 class="h5 fw-bold text-dark mb-1">{{ $prevActivity?->title }}</h2>
                        <div class="text-muted small">
                            <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>{{ $prevActivity?->activity_date?->format('d-m-Y') }}
                            &bull; <i class="bi bi-geo-alt me-1" aria-hidden="true"></i>{{ $prevActivity?->location }}
                        </div>
                    </div>

                    <div class="col-12 col-lg-4 text-lg-end">
                        @if ($existingAtt !== null)
                            <div class="p-3 rounded-3 bg-light border text-start">
                                <div class="small text-muted mb-1">Status Presensi Anda:</div>
                                <x-status-badge :status="$existingAtt->status" />
                                <div class="small text-muted mt-1">
                                    Tercatat pada {{ $existingAtt->scanned_at?->format('d/m/Y H:i') }} WIB
                                </div>
                            </div>
                        @else
                            <form method="POST" action="{{ route($scanRoutePrefix . '.store') }}">
                                @csrf
                                <input type="hidden" name="token" value="{{ $rawToken }}">
                                <button type="submit" class="btn btn-primary btn-lg w-100 fw-semibold" data-loading-text="Mengirim presensi...">
                                    <i class="bi bi-send-check-fill" aria-hidden="true"></i>
                                    <span>Kirim Presensi Sekarang</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </x-card>
        @endif
    @endif

    {{-- Bagian 2: Pemindai Kamera & Formulir Kode Manual --}}
    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <x-card title="Pindai QR Code dengan Kamera" subtitle="Arahkan kamera belakang ke QR Code yang ditampilkan pengurus" icon="bi-camera">
                <div id="pkQrScannerContainer"
                     data-scan-page-url="{{ route($scanRoutePrefix . '.index') }}"
                     class="text-center">
                    <div id="pkQrReader"
                         class="mx-auto rounded-3 overflow-hidden border bg-dark d-none"
                         style="max-width: 420px; min-height: 260px;"></div>

                    <div id="pkQrPlaceholder" class="p-4 rounded-3 border bg-light my-2">
                        <i class="bi bi-qr-code-scan display-4 text-success d-block mb-2" aria-hidden="true"></i>
                        <p class="small text-muted mb-3">
                            Klik tombol di bawah untuk mengaktifkan kamera dan memindai QR Code sesi presensi.
                        </p>
                        <button type="button"
                                id="pkStartCameraBtn"
                                class="btn btn-primary px-4"
                                @disabled($member === null)>
                            <i class="bi bi-camera-video-fill" aria-hidden="true"></i>
                            <span>Mulai Kamera Pemindai</span>
                        </button>
                    </div>

                    <div class="mt-2 d-none" id="pkStopCameraWrap">
                        <button type="button" id="pkStopCameraBtn" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-stop-circle" aria-hidden="true"></i>
                            <span>Hentikan Kamera</span>
                        </button>
                    </div>

                    <div id="pkQrCameraFeedback" class="alert alert-warning small mt-3 mb-0 d-none text-start" role="alert"></div>
                </div>
            </x-card>
        </div>

        <div class="col-12 col-lg-5">
            <x-card title="Input Kode Manual" subtitle="Alternatif bila kamera perangkat tidak dapat digunakan" icon="bi-keyboard">
                <p class="text-muted small mb-3">
                    Masukkan 8 karakter kode manual (contoh: <code>ABCD-2345</code>) yang tertera di bawah QR Code sesi kegiatan.
                </p>

                <form method="POST" action="{{ route($scanRoutePrefix . '.store') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="manual_code" class="form-label small fw-semibold">
                            Kode Presensi Manual <span class="text-danger" aria-hidden="true">*</span>
                        </label>
                        <input type="text"
                               id="manual_code"
                               name="manual_code"
                               maxlength="12"
                               class="form-control form-control-lg text-uppercase font-monospace text-center @error('manual_code') is-invalid @enderror"
                               placeholder="XXXX-XXXX"
                               autocomplete="off"
                               @disabled($member === null)
                               required>
                        @error('manual_code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text small">
                            Huruf besar/kecil dan tanda strip (-) akan disesuaikan secara otomatis.
                        </div>
                    </div>

                    <button type="submit"
                            class="btn btn-primary w-100"
                            data-loading-text="Memeriksa kode..."
                            @disabled($member === null)>
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                        <span>Kirim Kode Presensi</span>
                    </button>
                </form>
            </x-card>
        </div>
    </div>
@endsection
