@extends('layouts.app')

@section('title', $activity->title . ' — Kegiatan')
@section('topbar_title', 'Detail Kegiatan')

@section('content')
    @php
        use App\Enums\ActivityStatus;

        $startTime = $activity->start_time ? substr((string) $activity->start_time, 0, 5) : '-';
        $endTime = $activity->end_time ? substr((string) $activity->end_time, 0, 5) : null;
    @endphp

    <x-page-header
        :title="$activity->title"
        :subtitle="($activity->category?->name ?? 'Kegiatan') . ' • ' . ($activity->activity_date?->format('d-m-Y') ?? '')"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('anggota.dashboard')],
            ['label' => 'Daftar Kegiatan', 'url' => route('anggota.activities.index')],
            ['label' => $activity->title],
        ]">
        <x-slot:actions>
            <a href="{{ route('anggota.activities.index') }}" class="btn btn-light">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Kembali ke Daftar</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    {{-- Banner jelas bila kegiatan Dibatalkan --}}
    @if ($activity->status === ActivityStatus::Cancelled)
        <div class="alert alert-danger d-flex align-items-center gap-3 mb-4" role="alert">
            <i class="bi bi-x-octagon-fill fs-3 flex-shrink-0" aria-hidden="true"></i>
            <div>
                <div class="fw-bold">Kegiatan Ini Telah Dibatalkan</div>
                <div class="small">Pelaksanaan kegiatan ini dibatalkan oleh pengurus. Silakan pantau jadwal kegiatan lainnya.</div>
            </div>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-12 col-lg-8">
            <x-card title="Rincian Kegiatan" icon="bi-calendar-event">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3 pb-3 border-bottom">
                    @if ($activity->status)
                        <x-status-badge :status="$activity->status" />
                    @endif
                    @if ($activity->target_organization)
                        <x-status-badge :status="$activity->target_organization" color="info" />
                    @endif
                    <span class="pk-badge pk-badge-secondary">
                        <i class="bi bi-tag" aria-hidden="true"></i>
                        <span>{{ $activity->category?->name ?? '-' }}</span>
                    </span>
                </div>

                @if ($activity->poster_path)
                    <div class="mb-4 text-center bg-light rounded-3 p-3 border">
                        <img src="{{ asset('storage/' . $activity->poster_path) }}"
                             alt="Poster {{ $activity->title }}"
                             class="img-fluid rounded-2"
                             style="max-height: 420px; width: auto;">
                    </div>
                @endif

                <h3 class="h6 fw-bold mb-2">Deskripsi Kegiatan</h3>
                @if ($activity->description)
                    <div class="text-body small" style="white-space: pre-line;">{{ $activity->description }}</div>
                @else
                    <p class="text-muted small fst-italic mb-0">Tidak ada deskripsi tambahan untuk kegiatan ini.</p>
                @endif
            </x-card>
        </div>

        <div class="col-12 col-lg-4">
            <x-card title="Waktu & Lokasi" icon="bi-geo-alt">
                <dl class="row small gy-2 mb-0">
                    <dt class="col-5 text-muted">Tanggal</dt>
                    <dd class="col-7 fw-semibold text-dark">{{ $activity->activity_date?->format('d-m-Y') ?? '-' }}</dd>

                    <dt class="col-5 text-muted">Waktu</dt>
                    <dd class="col-7">{{ $startTime }}{{ $endTime ? ' - ' . $endTime : ' - Selesai' }} WIB</dd>

                    <dt class="col-5 text-muted">Lokasi</dt>
                    <dd class="col-7 fw-semibold">{{ $activity->location }}</dd>

                    <dt class="col-5 text-muted">Penyelenggara</dt>
                    <dd class="col-7">{{ $activity->organizer ?? 'PR IPNU & IPPNU Ranting Nglarangan' }}</dd>

                    <dt class="col-5 text-muted">Sasaran</dt>
                    <dd class="col-7">{{ $activity->target_organization?->label() ?? '-' }}</dd>

                    <dt class="col-5 text-muted">Kuota Peserta</dt>
                    <dd class="col-7">
                        @if ($activity->quota !== null)
                            {{ number_format($activity->quota, 0, ',', '.') }} orang
                        @else
                            Terbuka (Tanpa batas kuota)
                        @endif
                    </dd>
                </dl>
            </x-card>
        </div>
    </div>
@endsection
