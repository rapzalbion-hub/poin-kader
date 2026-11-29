@extends('layouts.app')

@section('title', 'Dashboard Admin Utama')
@section('topbar_title', 'Dashboard Admin Utama')

@section('content')
    <x-page-header
        title="Dashboard Admin Utama"
        subtitle="Ringkasan data anggota, kegiatan, presensi, dan poin kader IPNU & IPPNU Ranting Nglarangan." />

    {{-- 6 Kartu Statistik Utama --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-4">
            <x-stat-card
                icon="bi-person-check-fill"
                label="Total Anggota IPNU"
                :value="number_format($stats['total_ipnu'], 0, ',', '.')"
                description="Kader putra terdaftar (peran Anggota)"
                color="primary" />
        </div>
        <div class="col-12 col-sm-6 col-xl-4">
            <x-stat-card
                icon="bi-person-heart"
                label="Total Anggota IPPNU"
                :value="number_format($stats['total_ippnu'], 0, ',', '.')"
                description="Kader putri terdaftar (peran Anggota)"
                color="success" />
        </div>
        <div class="col-12 col-sm-6 col-xl-4">
            <x-stat-card
                icon="bi-person-badge-fill"
                label="Total Pengurus"
                :value="number_format($stats['total_pengurus'], 0, ',', '.')"
                description="Akun pengurus operasional ranting"
                color="info" />
        </div>
        <div class="col-12 col-sm-6 col-xl-4">
            <x-stat-card
                icon="bi-calendar-event-fill"
                label="Total Kegiatan"
                :value="number_format($stats['total_activities'], 0, ',', '.')"
                description="Seluruh kegiatan yang tercatat"
                color="primary" />
        </div>
        <div class="col-12 col-sm-6 col-xl-4">
            <x-stat-card
                icon="bi-hourglass-split"
                label="Presensi Pending"
                :value="number_format($stats['pending_attendances'], 0, ',', '.')"
                description="Menunggu verifikasi pengurus"
                color="warning" />
        </div>
        <div class="col-12 col-sm-6 col-xl-4">
            <x-stat-card
                icon="bi-coin"
                label="Total Poin"
                :value="number_format($stats['total_points'], 0, ',', '.')"
                description="Akumulasi buku besar poin kader"
                color="success" />
        </div>
    </div>

    {{-- Kegiatan Mendatang & Aktivitas Terbaru --}}
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-7">
            <x-card title="Kegiatan Mendatang" subtitle="Jadwal kegiatan yang dipublikasikan atau sedang berlangsung" icon="bi-calendar-week" class="h-100">
                <x-slot:headerActions>
                    <a href="{{ route('admin.activities.index') }}" class="btn btn-light btn-sm">
                        <span>Lihat Semua</span>
                        <i class="bi bi-arrow-right-short" aria-hidden="true"></i>
                    </a>
                </x-slot:headerActions>

                @if ($upcomingActivities->isEmpty())
                    <x-empty-state
                        icon="bi-calendar2-week"
                        title="Belum Ada Kegiatan Mendatang"
                        message="Jadwal kegiatan yang telah dipublikasikan atau sedang berlangsung akan tampil di sini.">
                        <a href="{{ route('admin.activities.create') }}" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-calendar-plus" aria-hidden="true"></i>
                            <span>Buat Kegiatan</span>
                        </a>
                    </x-empty-state>
                @else
                    {{-- Tabel Desktop --}}
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Kegiatan</th>
                                    <th>Tanggal</th>
                                    <th>Sasaran</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($upcomingActivities as $activity)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.activities.show', $activity) }}" class="fw-semibold text-dark text-decoration-none d-block">
                                                {{ $activity->title }}
                                            </a>
                                            <div class="text-muted small">{{ $activity->category?->name ?? '-' }} &bull; {{ $activity->location ?? 'Lokasi belum diatur' }}</div>
                                        </td>
                                        <td class="small">
                                            <div>{{ $activity->activity_date?->format('d/m/Y') }}</div>
                                            <div class="text-muted">{{ $activity->start_time ? substr((string) $activity->start_time, 0, 5) . ' WIB' : '' }}</div>
                                        </td>
                                        <td>
                                            @if ($activity->target_organization)
                                                <x-status-badge :status="$activity->target_organization" color="info" />
                                            @endif
                                        </td>
                                        <td>
                                            @if ($activity->status)
                                                <x-status-badge :status="$activity->status" />
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Kartu Bertumpuk Mobile --}}
                    <div class="d-md-none">
                        @foreach ($upcomingActivities as $activity)
                            <div class="pk-mobile-stack-item">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <a href="{{ route('admin.activities.show', $activity) }}" class="fw-semibold text-dark text-decoration-none">
                                        {{ $activity->title }}
                                    </a>
                                    @if ($activity->status)
                                        <x-status-badge :status="$activity->status" />
                                    @endif
                                </div>
                                <div class="text-muted small mb-2">
                                    {{ $activity->category?->name ?? '-' }} &bull; {{ $activity->activity_date?->format('d/m/Y') }}
                                </div>
                                @if ($activity->target_organization)
                                    <x-status-badge :status="$activity->target_organization" color="info" />
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>

        <div class="col-12 col-lg-5">
            <x-card title="Aktivitas Terbaru" subtitle="Jejak aktivitas sistem terbaru" icon="bi-clock-history" class="h-100">
                @if ($recentAuditLogs->isEmpty())
                    <x-empty-state
                        icon="bi-journal-text"
                        title="Belum Ada Aktivitas Tercatat"
                        message="Jejak aktivitas pengguna dan pengelolaan data akan muncul di sini." />
                @else
                    <div class="d-flex flex-column gap-3">
                        @foreach ($recentAuditLogs as $log)
                            <div class="d-flex align-items-start gap-3 pb-3 {{ ! $loop->last ? 'border-bottom' : '' }}">
                                <div class="pk-badge pk-badge-primary p-2 rounded-3 flex-shrink-0" aria-hidden="true">
                                    <i class="bi bi-activity"></i>
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex justify-content-between align-items-center gap-2">
                                        <span class="fw-semibold small text-dark text-truncate">{{ $log->user_label ?? 'Sistem' }}</span>
                                        <span class="text-muted" style="font-size: 0.75rem;">{{ $log->created_at?->format('d/m H:i') }}</span>
                                    </div>
                                    <div class="small text-muted">
                                        <span class="badge bg-light text-dark border me-1">{{ $log->action }}</span>
                                        <span>{{ $log->description }}</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>
    </div>

    {{-- Tempat Grafik & Leaderboard (Segera Tersedia di Tahap Berikutnya) --}}
    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <x-card title="Statistik Partisipasi & Poin Bulanan" icon="bi-bar-chart-line" class="h-100">
                <x-empty-state
                    icon="bi-graph-up-arrow"
                    title="Grafik Analitik Segera Tersedia"
                    message="Visualisasi grafik tren kehadiran dan distribusi poin bulanan akan diaktifkan pada tahap pengembangan analitik & laporan." />
            </x-card>
        </div>
        <div class="col-12 col-lg-5">
            <x-card title="Peringkat Kader Teraktif (Leaderboard)" icon="bi-trophy" class="h-100">
                <x-empty-state
                    icon="bi-trophy"
                    title="Leaderboard Segera Tersedia"
                    message="Daftar peringkat kader IPNU & IPPNU dengan perolehan poin tertinggi akan tampil di bagian ini." />
            </x-card>
        </div>
    </div>
@endsection
