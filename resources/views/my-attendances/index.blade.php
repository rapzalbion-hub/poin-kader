@extends('layouts.app')

@section('title', 'Riwayat Presensi Saya')
@section('topbar_title', 'Riwayat Presensi Saya')

@section('content')
    <x-page-header
        title="Riwayat Presensi Saya"
        subtitle="Pantau daftar kehadiran kegiatan, status verifikasi pengurus, dan perolehan poin Anda.">
        <x-slot:actions>
            <a href="{{ route($scanRoute) }}" class="btn btn-primary">
                <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                <span>Scan QR Presensi</span>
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

    {{-- Filter Status --}}
    <x-card class="mb-4" bodyClass="p-3">
        <form method="GET" action="{{ route($historyRoute) }}" class="row g-2 align-items-center" data-no-loading>
            <div class="col-12 col-sm-6 col-md-4">
                <select name="status" class="form-select" aria-label="Filter status presensi">
                    <option value="">Semua Status Presensi</option>
                    @foreach (\App\Enums\AttendanceStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>
                            {{ $st->label() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-funnel" aria-hidden="true"></i>
                    <span>Terapkan</span>
                </button>
                @if ($filters['status'] !== '')
                    <a href="{{ route($historyRoute) }}" class="btn btn-light">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>Reset</span>
                    </a>
                @endif
            </div>
        </form>
    </x-card>

    {{-- Daftar Riwayat Presensi --}}
    <x-card bodyClass="p-0">
        @if ($attendances->isEmpty())
            <x-empty-state
                icon="bi-clock-history"
                title="Belum Ada Riwayat Presensi"
                message="Anda belum memiliki catatan presensi kegiatan atau tidak ada yang sesuai dengan filter status.">
                <a href="{{ route($scanRoute) }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-qr-code-scan" aria-hidden="true"></i>
                    <span>Scan QR Presensi Sekarang</span>
                </a>
            </x-empty-state>
        @else
            {{-- Tabel Desktop --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Kegiatan</th>
                            <th>Waktu Scan</th>
                            <th>Peran &amp; Metode</th>
                            <th>Status</th>
                            <th>Poin Diperoleh</th>
                            <th class="pe-4">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($attendances as $att)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold text-dark">{{ $att->activity?->title ?? 'Kegiatan' }}</div>
                                    <div class="text-muted small">
                                        {{ $att->activity?->category?->name ?? '-' }}
                                        &bull; {{ $att->activity?->activity_date?->format('d/m/Y') ?? '-' }}
                                    </div>
                                </td>
                                <td class="small">{{ $att->scanned_at?->format('d/m/Y H:i') }} WIB</td>
                                <td class="small">
                                    <div class="fw-semibold">{{ $att->participation_role?->label() ?? 'Peserta' }}</div>
                                    <div class="text-muted">{{ $att->method?->label() ?? '-' }}</div>
                                </td>
                                <td>
                                    @if ($att->status)
                                        <x-status-badge :status="$att->status" />
                                    @endif
                                </td>
                                <td>
                                    @if ($att->earnTransaction)
                                        <span class="fw-bold text-success">+{{ $att->earnTransaction->points }} Poin</span>
                                    @elseif ($att->isPending())
                                        <span class="text-muted small">Menunggu verifikasi</span>
                                    @else
                                        <span class="text-muted small">0 Poin</span>
                                    @endif
                                </td>
                                <td class="pe-4 small">
                                    @if ($att->isRejected() && $att->rejection_reason)
                                        <span class="text-danger">Ditolak: {{ $att->rejection_reason }}</span>
                                    @elseif ($att->isApproved())
                                        <span class="text-muted">Disetujui ({{ $att->verified_at?->format('d/m/Y') }})</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Kartu Mobile --}}
            <div class="d-md-none p-3">
                @foreach ($attendances as $att)
                    <div class="pk-mobile-stack-item">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <div class="fw-bold text-dark">{{ $att->activity?->title ?? 'Kegiatan' }}</div>
                            @if ($att->status)
                                <x-status-badge :status="$att->status" />
                            @endif
                        </div>
                        <div class="small text-muted mb-2">
                            <div>{{ $att->activity?->category?->name ?? '-' }} &bull; Scan: {{ $att->scanned_at?->format('d/m/Y H:i') }} WIB</div>
                            <div>Peran: <strong>{{ $att->participation_role?->label() ?? 'Peserta' }}</strong> ({{ $att->method?->label() }})</div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top small">
                            @if ($att->earnTransaction)
                                <span class="fw-bold text-success">+{{ $att->earnTransaction->points }} Poin</span>
                            @elseif ($att->isPending())
                                <span class="text-muted">Menunggu verifikasi</span>
                            @else
                                <span class="text-muted">0 Poin</span>
                            @endif

                            @if ($att->isRejected() && $att->rejection_reason)
                                <span class="text-danger text-end">Alasan: {{ $att->rejection_reason }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($attendances->hasPages())
                <div class="px-4 py-3 border-top">
                    {{ $attendances->links() }}
                </div>
            @endif
        @endif
    </x-card>
@endsection
