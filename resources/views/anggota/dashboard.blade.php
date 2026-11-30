@extends('layouts.app')

@section('title', 'Dashboard Anggota')
@section('topbar_title', 'Dashboard Anggota')

@section('content')
    {{-- Kartu Sapaan & Ringkasan Kader --}}
    <div class="card pk-card border-0 mb-4" style="background: linear-gradient(135deg, #065F46 0%, #047857 100%); color: #FFFFFF;">
        <div class="card-body p-4">
            <div class="row align-items-center gy-3">
                <div class="col-12 col-md-8">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        @if ($member?->organization)
                            <span class="badge bg-white text-dark fw-bold px-3 py-1">
                                {{ $member->organization->label() }}
                            </span>
                            <span class="small" style="color: #D1FAE5;">
                                {{ $member->organization->fullName() }}
                            </span>
                        @else
                            <span class="badge bg-warning text-dark fw-semibold px-3 py-1">
                                Profil Keanggotaan Belum Terhubung
                            </span>
                        @endif
                    </div>

                    <h1 class="h4 fw-bold text-white mb-1">
                        Assalamu'alaikum, {{ $user->name }}!
                    </h1>
                    <p class="small mb-3" style="color: #ECFDF5;">
                        @if ($member?->nia)
                            NIA: <strong>{{ $member->nia }}</strong> &bull;
                        @endif
                        Tetap semangat mengikuti kegiatan dan berkhidmat di Ranting Nglarangan.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('anggota.scan.index') }}" class="btn btn-light fw-semibold text-dark">
                            <i class="bi bi-qr-code-scan text-success" aria-hidden="true"></i>
                            <span>Scan QR Presensi</span>
                        </a>
                        <a href="{{ route('anggota.attendances.index') }}" class="btn btn-outline-light">
                            <i class="bi bi-clock-history" aria-hidden="true"></i>
                            <span>Riwayat Presensi</span>
                        </a>
                    </div>
                </div>

                <div class="col-12 col-md-4 text-md-end">
                    <div class="d-inline-block text-start text-md-end p-3 rounded-3" style="background-color: rgba(255, 255, 255, 0.12);">
                        <div class="small" style="color: #D1FAE5;">Total Poin Saya</div>
                        <div class="display-6 fw-bold text-white lh-1 my-1">
                            {{ number_format($totalPoints, 0, ',', '.') }}
                        </div>
                        <div class="small" style="color: #D1FAE5;">Poin Keaktifan</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- Kegiatan Mendatang --}}
        <div class="col-12 col-lg-6">
            <x-card title="Kegiatan Mendatang" subtitle="Jadwal kegiatan untuk diikuti" icon="bi-calendar-event" class="h-100">
                <x-slot:headerActions>
                    <a href="{{ route('anggota.activities.index') }}" class="btn btn-light btn-sm">
                        <span>Lihat Semua</span>
                        <i class="bi bi-arrow-right-short" aria-hidden="true"></i>
                    </a>
                </x-slot:headerActions>

                @if ($upcomingActivities->isEmpty())
                    <x-empty-state
                        icon="bi-calendar2-x"
                        title="Belum Ada Kegiatan Mendatang"
                        message="Saat ini belum ada jadwal kegiatan baru yang dipublikasikan." />
                @else
                    <div class="d-flex flex-column gap-2">
                        @foreach ($upcomingActivities as $activity)
                            <div class="pk-mobile-stack-item mb-0">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <a href="{{ route('anggota.activities.show', $activity) }}" class="fw-semibold text-dark text-decoration-none">
                                        {{ $activity->title }}
                                    </a>
                                    @if ($activity->status)
                                        <x-status-badge :status="$activity->status" />
                                    @endif
                                </div>
                                <div class="text-muted small">
                                    <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>{{ $activity->activity_date?->format('d/m/Y') }}
                                    @if ($activity->location)
                                        &bull; <i class="bi bi-geo-alt me-1" aria-hidden="true"></i>{{ $activity->location }}
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>

        {{-- Status & Riwayat Presensi Terbaru --}}
        <div class="col-12 col-lg-6">
            <x-card title="Status Presensi Terakhir Saya" subtitle="Status verifikasi kehadiran kegiatan" icon="bi-clock-history" class="h-100">
                <x-slot:headerActions>
                    <a href="{{ route('anggota.attendances.index') }}" class="btn btn-light btn-sm">
                        <span>Lihat Semua</span>
                        <i class="bi bi-arrow-right-short" aria-hidden="true"></i>
                    </a>
                </x-slot:headerActions>

                @if ($recentAttendances->isEmpty())
                    <x-empty-state
                        icon="bi-qr-code-scan"
                        title="Belum Ada Riwayat Presensi"
                        message="Riwayat kehadiran Anda pada kegiatan ranting akan ditampilkan di sini.">
                        <a href="{{ route('anggota.scan.index') }}" class="btn btn-primary btn-sm">
                            <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                            <span>Scan QR Presensi</span>
                        </a>
                    </x-empty-state>
                @else
                    <div class="d-flex flex-column gap-2">
                        @foreach ($recentAttendances as $attendance)
                            <div class="pk-mobile-stack-item mb-0 d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <div class="fw-semibold text-dark small">{{ $attendance->activity?->title ?? 'Kegiatan' }}</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">
                                        {{ $attendance->scanned_at?->format('d/m/Y H:i') }} WIB
                                        &bull; {{ $attendance->participation_role?->label() }}
                                    </div>
                                    @if ($attendance->isRejected() && $attendance->rejection_reason)
                                        <div class="text-danger" style="font-size: 0.75rem;">
                                            Alasan: {{ $attendance->rejection_reason }}
                                        </div>
                                    @endif
                                </div>
                                @if ($attendance->status)
                                    <x-status-badge :status="$attendance->status" />
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>

        {{-- Badge & Penghargaan Saya --}}
        <div class="col-12">
            <x-card title="Badge & Penghargaan Saya" subtitle="Apresiasi pencapaian keaktifan kader" icon="bi-award">
                @if ($badges->isEmpty())
                    <x-empty-state
                        icon="bi-award"
                        title="Belum Ada Badge Diperoleh"
                        message="Ikuti kegiatan secara rutin dan kumpulkan poin untuk meraih badge apresiasi kader." />
                @else
                    <div class="row g-3">
                        @foreach ($badges as $badge)
                            <div class="col-12 col-sm-6 col-md-4">
                                <div class="pk-mobile-stack-item mb-0 d-flex align-items-center gap-3">
                                    <div class="pk-badge pk-badge-primary p-3 rounded-3 fs-4" aria-hidden="true">
                                        <i class="bi {{ $badge->icon ?: 'bi-award-fill' }}"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark small">{{ $badge->name }}</div>
                                        <div class="text-muted" style="font-size: 0.78rem;">{{ $badge->description }}</div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>
    </div>
@endsection
