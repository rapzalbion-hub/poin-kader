@extends('layouts.app')

@section('title', 'Dashboard Pengurus')
@section('topbar_title', 'Dashboard Pengurus')

@section('content')
    <x-page-header
        title="Dashboard Pengurus"
        subtitle="Pantau data anggota, jadwal kegiatan, dan antrean verifikasi presensi kader.">
        <x-slot:actions>
            <a href="{{ route('pengurus.scan.index') }}" class="btn btn-outline-primary">
                <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                <span>Scan QR Presensi</span>
            </a>
            <a href="{{ route('pengurus.qr-sessions.index') }}" class="btn btn-outline-primary">
                <i class="bi bi-qr-code" aria-hidden="true"></i>
                <span>Buat Sesi Presensi</span>
            </a>
            <a href="{{ route('pengurus.activities.create') }}" class="btn btn-primary">
                <i class="bi bi-calendar-plus-fill" aria-hidden="true"></i>
                <span>Buat Kegiatan</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    {{-- 3 Kartu Statistik Pengurus --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <x-stat-card
                icon="bi-people-fill"
                label="Total Anggota"
                :value="number_format($stats['total_members'], 0, ',', '.')"
                description="Kader IPNU & IPPNU terdaftar"
                color="primary" />
        </div>
        <div class="col-12 col-md-4">
            <x-stat-card
                icon="bi-calendar-event-fill"
                label="Total Kegiatan"
                :value="number_format($stats['total_activities'], 0, ',', '.')"
                description="Seluruh kegiatan yang tercatat"
                color="info" />
        </div>
        <div class="col-12 col-md-4">
            <x-stat-card
                icon="bi-hourglass-split"
                label="Presensi Pending"
                :value="number_format($stats['pending_attendances'], 0, ',', '.')"
                description="Menunggu verifikasi pengurus"
                color="warning" />
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <x-card title="Kegiatan Mendatang" subtitle="Jadwal kegiatan yang dipublikasikan atau sedang berlangsung" icon="bi-calendar-week" class="h-100">
                <x-slot:headerActions>
                    <a href="{{ route('pengurus.activities.index') }}" class="btn btn-light btn-sm">
                        <span>Lihat Semua</span>
                        <i class="bi bi-arrow-right-short" aria-hidden="true"></i>
                    </a>
                </x-slot:headerActions>

                @if ($upcomingActivities->isEmpty())
                    <x-empty-state
                        icon="bi-calendar2-week"
                        title="Belum Ada Kegiatan Mendatang"
                        message="Jadwal kegiatan aktif yang akan datang akan ditampilkan di bagian ini.">
                        <a href="{{ route('pengurus.activities.create') }}" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-calendar-plus" aria-hidden="true"></i>
                            <span>Buat Kegiatan</span>
                        </a>
                    </x-empty-state>
                @else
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
                                            <a href="{{ route('pengurus.activities.show', $activity) }}" class="fw-semibold text-dark text-decoration-none d-block">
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

                    <div class="d-md-none">
                        @foreach ($upcomingActivities as $activity)
                            <div class="pk-mobile-stack-item">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <a href="{{ route('pengurus.activities.show', $activity) }}" class="fw-semibold text-dark text-decoration-none">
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
            <x-card title="Antrean Verifikasi Presensi" subtitle="Presensi kader yang membutuhkan persetujuan" icon="bi-patch-check" class="mb-4">
                <x-slot:headerActions>
                    <a href="{{ route('pengurus.attendances.index') }}" class="btn btn-light btn-sm">
                        <span>Verifikasi Semua</span>
                        <i class="bi bi-arrow-right-short" aria-hidden="true"></i>
                    </a>
                </x-slot:headerActions>

                @if (($pendingAttendancesList ?? collect())->isEmpty())
                    <x-empty-state
                        icon="bi-clipboard-check"
                        title="Belum Ada Antrean Verifikasi"
                        message="Daftar presensi anggota yang perlu diverifikasi pengurus akan muncul di sini." />
                @else
                    <div class="d-flex flex-column gap-2">
                        @foreach ($pendingAttendancesList as $att)
                            <div class="pk-mobile-stack-item mb-0 d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <div class="fw-semibold text-dark small">{{ $att->member?->user?->name ?? 'Kader' }}</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">
                                        {{ $att->activity?->title ?? 'Kegiatan' }} &bull; {{ $att->scanned_at?->format('d/m H:i') }} WIB
                                    </div>
                                </div>
                                <a href="{{ route('pengurus.attendances.show', $att) }}" class="btn btn-outline-primary btn-sm">
                                    Periksa
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <x-card title="Status Presensi Terakhir Saya" subtitle="Kehadiran pribadi Anda sebagai pengurus" icon="bi-person-check">
                <x-slot:headerActions>
                    <a href="{{ route('pengurus.my-attendances.index') }}" class="btn btn-light btn-sm">
                        <span>Riwayat Saya</span>
                    </a>
                </x-slot:headerActions>

                @if (empty($lastOwnAttendance))
                    <x-empty-state
                        icon="bi-qr-code-scan"
                        title="Belum Ada Presensi Pribadi"
                        message="Anda belum melakukan scan presensi pada kegiatan ranting.">
                        <a href="{{ route('pengurus.scan.index') }}" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                            <span>Scan QR Presensi</span>
                        </a>
                    </x-empty-state>
                @else
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <div class="fw-bold text-dark">{{ $lastOwnAttendance->activity?->title ?? 'Kegiatan' }}</div>
                            <div class="text-muted small">
                                Scan: {{ $lastOwnAttendance->scanned_at?->format('d/m/Y H:i') }} WIB
                                &bull; Peran: {{ $lastOwnAttendance->participation_role?->label() }}
                            </div>
                            @if ($lastOwnAttendance->earnTransaction)
                                <div class="text-success small fw-bold mt-1">
                                    +{{ $lastOwnAttendance->earnTransaction->points }} Poin Diperoleh
                                </div>
                            @elseif ($lastOwnAttendance->isRejected() && $lastOwnAttendance->rejection_reason)
                                <div class="text-danger small mt-1">
                                    Alasan ditolak: {{ $lastOwnAttendance->rejection_reason }}
                                </div>
                            @endif
                        </div>
                        <x-status-badge :status="$lastOwnAttendance->status" />
                    </div>
                @endif
            </x-card>
        </div>
    </div>
@endsection
