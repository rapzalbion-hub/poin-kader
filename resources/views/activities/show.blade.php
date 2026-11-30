@extends('layouts.app')

@section('title', 'Detail Kegiatan — ' . $activity->title)
@section('topbar_title', 'Detail Kegiatan')

@section('content')
    @php
        use App\Enums\ActivityStatus;

        $dashboardRoute = str_starts_with($routePrefix, 'admin.') ? route('admin.dashboard') : route('pengurus.dashboard');
        $qrRoutePrefix = str_starts_with($routePrefix, 'admin.') ? 'admin.qr-sessions' : 'pengurus.qr-sessions';
        $attendanceRoutePrefix = str_starts_with($routePrefix, 'admin.') ? 'admin.attendances' : 'pengurus.attendances';
        $startTime = $activity->start_time ? substr((string) $activity->start_time, 0, 5) : '-';
        $endTime = $activity->end_time ? substr((string) $activity->end_time, 0, 5) : null;
        $allowedTransitions = $activity->status?->allowedTransitions() ?? [];
        $canDelete = $activity->status === ActivityStatus::Draft && ! $hasHistory;
        $isToday = $activity->activity_date?->format('Y-m-d') === now()->toDateString();
        $canOpenQrSession = $isToday
            && in_array($activity->status, [ActivityStatus::Published, ActivityStatus::Ongoing], true)
            && empty($openQrSession);
        $counts = $attendanceCounts ?? ['pending' => 0, 'approved' => 0, 'rejected' => 0];
    @endphp

    <x-page-header
        :title="$activity->title"
        :subtitle="($activity->category?->name ?? 'Kegiatan') . ' • ' . ($activity->activity_date?->format('d-m-Y') ?? '')"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => $dashboardRoute],
            ['label' => 'Kegiatan', 'url' => route($routePrefix . '.index')],
            ['label' => $activity->title],
        ]">
        <x-slot:actions>
            <a href="{{ route($routePrefix . '.index') }}" class="btn btn-light">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Daftar Kegiatan</span>
            </a>

            @if ($activity->status?->isEditable())
                <a href="{{ route($routePrefix . '.edit', $activity) }}" class="btn btn-primary">
                    <i class="bi bi-pencil" aria-hidden="true"></i>
                    <span>Ubah Kegiatan</span>
                </a>
            @endif

            @if ($canDelete)
                <form method="POST"
                      action="{{ route($routePrefix . '.destroy', $activity) }}"
                      class="d-inline"
                      data-confirm="Hapus kegiatan draft '{{ $activity->title }}'? Tindakan ini akan menghapus kegiatan dari daftar.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger" data-loading-text="Menghapus...">
                        <i class="bi bi-trash" aria-hidden="true"></i>
                        <span>Hapus Draft</span>
                    </button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Peringatan non-blokir bila tanggal tidak tercakup Periode Kepengurusan --}}
    @if ($periodWarning)
        <x-alert type="warning" :message="$periodWarning" :dismissible="false" class="mb-4" />
    @endif

    @if ($errors->any())
        <x-alert type="danger" :message="$errors->first()" :dismissible="false" class="mb-4" />
    @endif

    <div class="row g-4">
        {{-- Kolom Kiri: Rincian Kegiatan & Deskripsi --}}
        <div class="col-12 col-lg-8">
            <x-card title="Informasi Kegiatan" icon="bi-calendar-event" class="mb-4">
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

                <dl class="row small gy-2 mb-4">
                    <dt class="col-sm-4 text-muted">Nama Kegiatan</dt>
                    <dd class="col-sm-8 fw-semibold text-dark">{{ $activity->title }}</dd>

                    <dt class="col-sm-4 text-muted">Kategori</dt>
                    <dd class="col-sm-8">{{ $activity->category?->name ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Tanggal Pelaksanaan</dt>
                    <dd class="col-sm-8 fw-semibold">{{ $activity->activity_date?->format('d-m-Y') ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Waktu Pelaksanaan</dt>
                    <dd class="col-sm-8">{{ $startTime }}{{ $endTime ? ' - ' . $endTime : ' - Selesai' }} WIB</dd>

                    <dt class="col-sm-4 text-muted">Lokasi</dt>
                    <dd class="col-sm-8">{{ $activity->location }}</dd>

                    <dt class="col-sm-4 text-muted">Penyelenggara</dt>
                    <dd class="col-sm-8">{{ $activity->organizer ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Organisasi Sasaran</dt>
                    <dd class="col-sm-8">{{ $activity->target_organization?->label() ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Kuota Peserta</dt>
                    <dd class="col-sm-8">
                        @if ($activity->quota !== null)
                            {{ number_format($seatsTaken, 0, ',', '.') }} / {{ number_format($activity->quota, 0, ',', '.') }} orang
                        @else
                            Tidak dibatasi
                        @endif
                    </dd>

                    <dt class="col-sm-4 text-muted">Dibuat Oleh</dt>
                    <dd class="col-sm-8">{{ $activity->creator?->name ?? '-' }} ({{ $activity->created_at?->format('d/m/Y H:i') }})</dd>
                </dl>

                <div class="border-top pt-3">
                    <h3 class="h6 fw-bold mb-2">Deskripsi Kegiatan</h3>
                    @if ($activity->description)
                        <div class="text-body small" style="white-space: pre-line;">{{ $activity->description }}</div>
                    @else
                        <p class="text-muted small fst-italic mb-0">Tidak ada deskripsi tambahan untuk kegiatan ini.</p>
                    @endif
                </div>
            </x-card>
        </div>

        {{-- Kolom Kanan: Statistik Presensi, Sesi QR & Perpindahan Status --}}
        <div class="col-12 col-lg-4">
            <x-card title="Ringkasan Presensi Kegiatan" icon="bi-people-fill" class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <span class="text-muted small">Total Presensi Tercatat</span>
                    <span class="h5 fw-bold mb-0">{{ number_format($attendancesCount, 0, ',', '.') }}</span>
                </div>

                <div class="row g-2 text-center mb-3">
                    <div class="col-4">
                        <div class="p-2 rounded-3 border bg-light">
                            <div class="small text-muted">Menunggu</div>
                            <div class="fw-bold text-warning fs-5">{{ number_format($counts['pending'], 0, ',', '.') }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded-3 border bg-light">
                            <div class="small text-muted">Disetujui</div>
                            <div class="fw-bold text-success fs-5">{{ number_format($counts['approved'], 0, ',', '.') }}</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded-3 border bg-light">
                            <div class="small text-muted">Ditolak</div>
                            <div class="fw-bold text-danger fs-5">{{ number_format($counts['rejected'], 0, ',', '.') }}</div>
                        </div>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    @if (! empty($openQrSession))
                        <a href="{{ route($qrRoutePrefix . '.show', $openQrSession) }}" class="btn btn-success">
                            <i class="bi bi-qr-code" aria-hidden="true"></i>
                            <span>Lihat Sesi QR Aktif</span>
                        </a>
                    @elseif ($canOpenQrSession)
                        <a href="{{ route($qrRoutePrefix . '.index', ['activity_id' => $activity->id]) }}" class="btn btn-primary">
                            <i class="bi bi-qr-code" aria-hidden="true"></i>
                            <span>Buka Sesi Presensi</span>
                        </a>
                    @endif

                    <a href="{{ route($attendanceRoutePrefix . '.index', ['activity_id' => $activity->id, 'status' => 'all']) }}"
                       class="btn btn-outline-primary">
                        <i class="bi bi-patch-check" aria-hidden="true"></i>
                        <span>Verifikasi Presensi Kegiatan Ini</span>
                    </a>
                </div>
            </x-card>

            <x-card title="Status Pelaksanaan" icon="bi-arrow-repeat">
                <div class="mb-3">
                    <div class="small text-muted mb-1">Status Saat Ini:</div>
                    @if ($activity->status)
                        <x-status-badge :status="$activity->status" />
                    @endif
                </div>

                @if (empty($allowedTransitions))
                    <p class="text-muted small mb-0">
                        Kegiatan ini telah berstatus <strong>{{ $activity->status?->label() }}</strong> (final) dan tidak dapat diubah lagi statusnya.
                    </p>
                @else
                    <p class="text-muted small mb-3">
                        Pilih tindakan di bawah untuk memperbarui status pelaksanaan kegiatan:
                    </p>

                    <div class="d-flex flex-column gap-2">
                        @foreach ($allowedTransitions as $targetStatus)
                            @php
                                $btnConfig = match ($targetStatus) {
                                    ActivityStatus::Published => [
                                        'class' => 'btn-primary',
                                        'icon' => 'bi-send-check-fill',
                                        'label' => 'Publikasikan Kegiatan',
                                        'confirm' => "Publikasikan kegiatan '{$activity->title}'? Kegiatan akan terlihat oleh anggota sesuai sasaran organisasi.",
                                    ],
                                    ActivityStatus::Ongoing => [
                                        'class' => 'btn-warning text-dark',
                                        'icon' => 'bi-play-circle-fill',
                                        'label' => 'Tandai Sedang Berlangsung',
                                        'confirm' => "Ubah status kegiatan '{$activity->title}' menjadi Sedang Berlangsung?",
                                    ],
                                    ActivityStatus::Completed => [
                                        'class' => 'btn-success',
                                        'icon' => 'bi-check2-circle',
                                        'label' => 'Tandai Kegiatan Selesai',
                                        'confirm' => "Tandai kegiatan '{$activity->title}' sebagai Selesai? Setelah selesai, data kegiatan tidak dapat diubah lagi.",
                                    ],
                                    ActivityStatus::Cancelled => [
                                        'class' => 'btn-outline-danger',
                                        'icon' => 'bi-x-circle',
                                        'label' => 'Batalkan Kegiatan',
                                        'confirm' => "Batalkan kegiatan '{$activity->title}'? Status yang sudah dibatalkan bersifat final dan tidak dapat dikembalikan.",
                                    ],
                                    default => [
                                        'class' => 'btn-secondary',
                                        'icon' => 'bi-arrow-right-circle',
                                        'label' => 'Ubah ke ' . $targetStatus->label(),
                                        'confirm' => "Ubah status kegiatan menjadi {$targetStatus->label()}?",
                                    ],
                                };
                            @endphp
                            <form method="POST"
                                  action="{{ route($routePrefix . '.status', $activity) }}"
                                  data-confirm="{{ $btnConfig['confirm'] }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="to" value="{{ $targetStatus->value }}">
                                <button type="submit"
                                        class="btn {{ $btnConfig['class'] }} w-100"
                                        data-loading-text="Memperbarui status...">
                                    <i class="bi {{ $btnConfig['icon'] }}" aria-hidden="true"></i>
                                    <span>{{ $btnConfig['label'] }}</span>
                                </button>
                            </form>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>
    </div>
@endsection
