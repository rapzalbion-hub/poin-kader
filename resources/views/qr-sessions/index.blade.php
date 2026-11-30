@extends('layouts.app')

@section('title', 'Sesi QR Presensi')
@section('topbar_title', 'Sesi QR Presensi')

@section('content')
    @php
        $dashboardRoute = str_starts_with($routePrefix, 'admin.') ? route('admin.dashboard') : route('pengurus.dashboard');
        $activitiesRoutePrefix = str_starts_with($routePrefix, 'admin.') ? 'admin.activities' : 'pengurus.activities';
    @endphp

    <x-page-header
        title="Sesi QR Presensi"
        subtitle="Buka dan pantau sesi pemindaian QR Code & kode manual untuk kegiatan hari ini ({{ now()->format('d-m-Y') }})."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => $dashboardRoute],
            ['label' => 'QR Presensi'],
        ]" />

    @if ($errors->any())
        <x-alert type="danger" :message="$errors->first()" :dismissible="false" class="mb-4" />
    @endif

    <div class="row g-4 mb-4">
        {{-- Kolom Kiri: Form Buka Sesi QR untuk Kegiatan Hari Ini --}}
        <div class="col-12 col-lg-5">
            <x-card title="Buka Sesi Presensi Baru" subtitle="Hanya untuk kegiatan yang dijadwalkan hari ini" icon="bi-qr-code" class="h-100">
                @if ($todayActivities->isEmpty())
                    <x-empty-state
                        icon="bi-calendar2-event"
                        title="Tidak Ada Kegiatan Hari Ini"
                        message="Belum ada kegiatan berstatus Dipublikasikan atau Sedang Berlangsung yang dijadwalkan pada hari ini ({{ now()->format('d-m-Y') }}).">
                        <a href="{{ route($activitiesRoutePrefix . '.index') }}" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-calendar-week" aria-hidden="true"></i>
                            <span>Lihat Daftar Kegiatan</span>
                        </a>
                    </x-empty-state>
                @else
                    <form method="POST" action="{{ route($routePrefix . '.store') }}" novalidate>
                        @csrf

                        <div class="mb-3">
                            <label for="activity_id" class="form-label small fw-semibold">
                                Pilih Kegiatan Hari Ini <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <select id="activity_id"
                                    name="activity_id"
                                    class="form-select @error('activity_id') is-invalid @enderror"
                                    required>
                                <option value="">-- Pilih Kegiatan --</option>
                                @foreach ($todayActivities as $act)
                                    @php
                                        $openSession = $act->qrSessions->first();
                                        $isSelected = (int) old('activity_id', $selectedActivityId) === (int) $act->id;
                                    @endphp
                                    <option value="{{ $act->id }}"
                                            @selected($isSelected)
                                            @disabled($openSession !== null)>
                                        {{ $act->title }}
                                        ({{ $act->start_time ? substr((string) $act->start_time, 0, 5) : '' }} WIB)
                                        {{ $openSession !== null ? '— [Sesi Sedang Terbuka]' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('activity_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <x-form-input
                            name="duration_minutes"
                            type="number"
                            min="5"
                            max="240"
                            label="Durasi Sesi (Menit)"
                            :value="$defaultDuration"
                            helper="Rentang 5 s.d. 240 menit. Sesi otomatis berakhir setelah waktu habis atau saat ditutup manual."
                            :required="true" />

                        <button type="submit" class="btn btn-primary w-100" data-loading-text="Membuka sesi QR...">
                            <i class="bi bi-qr-code" aria-hidden="true"></i>
                            <span>Buka Sesi QR Presensi</span>
                        </button>
                    </form>
                @endif
            </x-card>
        </div>

        {{-- Kolom Kanan: Status Kegiatan Hari Ini --}}
        <div class="col-12 col-lg-7">
            <x-card title="Status Sesi Kegiatan Hari Ini" subtitle="Kegiatan aktif pada tanggal {{ now()->format('d-m-Y') }}" icon="bi-broadcast" class="h-100">
                @if ($todayActivities->isEmpty())
                    <x-empty-state
                        icon="bi-calendar-check"
                        title="Belum Ada Jadwal Hari Ini"
                        message="Kegiatan yang dijadwalkan hari ini akan muncul di sini beserta status sesi QR-nya." />
                @else
                    <div class="d-flex flex-column gap-3">
                        @foreach ($todayActivities as $act)
                            @php
                                $openSession = $act->qrSessions->first();
                            @endphp
                            <div class="p-3 rounded-3 border bg-white d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                                <div>
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <a href="{{ route($activitiesRoutePrefix . '.show', $act) }}" class="fw-bold text-dark text-decoration-none">
                                            {{ $act->title }}
                                        </a>
                                        <x-status-badge :status="$act->status" />
                                    </div>
                                    <div class="text-muted small">
                                        <i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $act->start_time ? substr((string) $act->start_time, 0, 5) : '-' }} WIB
                                        &bull; <i class="bi bi-geo-alt me-1" aria-hidden="true"></i>{{ $act->location }}
                                    </div>
                                </div>

                                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                    @if ($openSession)
                                        <span class="pk-badge pk-badge-success">
                                            <i class="bi bi-record-circle-fill" aria-hidden="true"></i>
                                            <span>Sesi Aktif</span>
                                        </span>
                                        <a href="{{ route($routePrefix . '.show', $openSession) }}" class="btn btn-primary btn-sm">
                                            <i class="bi bi-qr-code" aria-hidden="true"></i>
                                            <span>Tampilkan QR</span>
                                        </a>
                                    @else
                                        <span class="pk-badge pk-badge-secondary">Belum Ada Sesi Aktif</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>
    </div>

    {{-- Riwayat Sesi QR Terbaru --}}
    <x-card title="Daftar Sesi QR Terbaru" subtitle="Riwayat pembukaan sesi presensi QR Code" icon="bi-clock-history" bodyClass="p-0">
        @if ($sessions->isEmpty())
            <x-empty-state
                icon="bi-qr-code"
                title="Belum Ada Riwayat Sesi QR"
                message="Sesi QR yang pernah dibuka akan tercatat di tabel ini." />
        @else
            {{-- Tabel Desktop --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Kegiatan</th>
                            <th>Dibuka Pada</th>
                            <th>Kedaluwarsa Pada</th>
                            <th>Dibuka Oleh</th>
                            <th>Status Sesi</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sessions as $s)
                            @php
                                $isOpen = $s->isOpen();
                                $isClosed = $s->closed_at !== null;
                            @endphp
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold text-dark">{{ $s->activity?->title ?? 'Kegiatan Dihapus' }}</div>
                                    <div class="text-muted small">{{ $s->activity?->category?->name ?? '-' }}</div>
                                </td>
                                <td class="small">{{ $s->opens_at?->format('d/m/Y H:i') }} WIB</td>
                                <td class="small">{{ $s->expires_at?->format('d/m/Y H:i') }} WIB</td>
                                <td class="small">{{ $s->creator?->name ?? '-' }}</td>
                                <td>
                                    @if ($isOpen)
                                        <span class="pk-badge pk-badge-success">
                                            <i class="bi bi-broadcast" aria-hidden="true"></i> Aktif
                                        </span>
                                    @elseif ($isClosed)
                                        <span class="pk-badge pk-badge-secondary">
                                            Ditutup ({{ $s->closed_at->format('H:i') }})
                                        </span>
                                    @else
                                        <span class="pk-badge pk-badge-warning">Kedaluwarsa</span>
                                    @endif
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <a href="{{ route($routePrefix . '.show', $s) }}" class="btn btn-light btn-sm">
                                            <i class="bi bi-qr-code" aria-hidden="true"></i>
                                            <span>Detail / QR</span>
                                        </a>
                                        @if ($isOpen)
                                            <form method="POST"
                                                  action="{{ route($routePrefix . '.close', $s) }}"
                                                  class="d-inline"
                                                  data-confirm="Tutup sesi QR presensi untuk kegiatan '{{ $s->activity?->title }}' sekarang?">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-outline-danger btn-sm" data-loading-text="...">
                                                    <i class="bi bi-stop-circle" aria-hidden="true"></i>
                                                    <span>Tutup</span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Kartu Mobile --}}
            <div class="d-md-none p-3">
                @foreach ($sessions as $s)
                    @php
                        $isOpen = $s->isOpen();
                        $isClosed = $s->closed_at !== null;
                    @endphp
                    <div class="pk-mobile-stack-item">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <div class="fw-bold text-dark">{{ $s->activity?->title ?? 'Kegiatan' }}</div>
                            @if ($isOpen)
                                <span class="pk-badge pk-badge-success">Aktif</span>
                            @elseif ($isClosed)
                                <span class="pk-badge pk-badge-secondary">Ditutup</span>
                            @else
                                <span class="pk-badge pk-badge-warning">Kedaluwarsa</span>
                            @endif
                        </div>
                        <div class="small text-muted mb-2">
                            Dibuka: {{ $s->opens_at?->format('d/m/Y H:i') }} &bull; Berakhir: {{ $s->expires_at?->format('H:i') }} WIB
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route($routePrefix . '.show', $s) }}" class="btn btn-light btn-sm flex-grow-1">
                                <i class="bi bi-qr-code" aria-hidden="true"></i> Detail / QR
                            </a>
                            @if ($isOpen)
                                <form method="POST"
                                      action="{{ route($routePrefix . '.close', $s) }}"
                                      data-confirm="Tutup sesi QR presensi ini sekarang?">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Tutup Sesi</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($sessions->hasPages())
                <div class="px-4 py-3 border-top">
                    {{ $sessions->links() }}
                </div>
            @endif
        @endif
    </x-card>
@endsection
