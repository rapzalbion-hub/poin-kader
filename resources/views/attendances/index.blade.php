@extends('layouts.app')

@section('title', 'Verifikasi Presensi')
@section('topbar_title', 'Verifikasi Presensi')

@section('content')
    @php
        use App\Enums\AttendanceStatus;
        use App\Enums\ParticipationRole;

        $dashboardRoute = str_starts_with($routePrefix, 'admin.') ? route('admin.dashboard') : route('pengurus.dashboard');
        $currentUserId = auth()->id();
        $hasActiveFilter = $filters['status'] !== 'pending'
            || $filters['activity_id'] !== ''
            || $filters['organization'] !== ''
            || $filters['date_from'] !== ''
            || $filters['date_to'] !== ''
            || $filters['q'] !== '';
    @endphp

    <x-page-header
        title="Verifikasi Presensi Kader"
        subtitle="Periksa dan sahkan kehadiran kader agar poin keaktifan tercatat otomatis ke buku besar."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => $dashboardRoute],
            ['label' => 'Verifikasi Presensi'],
        ]" />

    @if ($errors->any())
        <x-alert type="danger" :message="$errors->first()" :dismissible="false" class="mb-3" />
    @endif

    {{-- Filter & Pencarian --}}
    <x-card class="mb-4" bodyClass="p-3">
        <form method="GET" action="{{ route($routePrefix . '.index') }}" class="row g-2 align-items-end" data-no-loading>
            <div class="col-12 col-md-6 col-lg-3">
                <label for="filter_q" class="form-label small fw-semibold mb-1">Cari Kader</label>
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted">
                        <i class="bi bi-search" aria-hidden="true"></i>
                    </span>
                    <input type="text"
                           id="filter_q"
                           name="q"
                           value="{{ $filters['q'] }}"
                           class="form-control"
                           placeholder="Nama, username, atau NIA...">
                </div>
            </div>

            <div class="col-6 col-md-6 col-lg-3">
                <label for="filter_activity" class="form-label small fw-semibold mb-1">Kegiatan</label>
                <select id="filter_activity" name="activity_id" class="form-select">
                    <option value="">Semua Kegiatan</option>
                    @foreach ($activities as $act)
                        <option value="{{ $act->id }}" @selected((string) $filters['activity_id'] === (string) $act->id)>
                            {{ $act->title }} ({{ $act->activity_date?->format('d/m/Y') }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <label for="filter_status" class="form-label small fw-semibold mb-1">Status</label>
                <select id="filter_status" name="status" class="form-select">
                    <option value="pending" @selected($filters['status'] === 'pending')>Menunggu (Pending)</option>
                    <option value="approved" @selected($filters['status'] === 'approved')>Disetujui</option>
                    <option value="rejected" @selected($filters['status'] === 'rejected')>Ditolak</option>
                    <option value="all" @selected($filters['status'] === 'all')>Semua Status</option>
                </select>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <label for="filter_org" class="form-label small fw-semibold mb-1">Organisasi</label>
                <select id="filter_org" name="organization" class="form-select">
                    <option value="">Semua (IPNU &amp; IPPNU)</option>
                    <option value="IPNU" @selected($filters['organization'] === 'IPNU')>IPNU</option>
                    <option value="IPPNU" @selected($filters['organization'] === 'IPPNU')>IPPNU</option>
                </select>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <label for="filter_date_from" class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" id="filter_date_from" name="date_from" value="{{ $filters['date_from'] }}" class="form-control">
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <label for="filter_date_to" class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" id="filter_date_to" name="date_to" value="{{ $filters['date_to'] }}" class="form-control">
            </div>

            <div class="col-6 col-md-4 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="bi bi-funnel" aria-hidden="true"></i>
                    <span>Terapkan</span>
                </button>
                @if ($hasActiveFilter)
                    <a href="{{ route($routePrefix . '.index') }}" class="btn btn-light" title="Reset ke antrean pending">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                    </a>
                @endif
            </div>
        </form>
    </x-card>

    {{-- Daftar Presensi --}}
    <x-card bodyClass="p-0">
        @if ($attendances->isEmpty())
            <x-empty-state
                icon="bi-patch-check"
                title="Tidak Ada Data Presensi"
                message="Tidak ada data presensi yang sesuai dengan filter saat ini." />
        @else
            {{-- Tabel Desktop --}}
            <div class="table-responsive d-none d-lg-block">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Kader</th>
                            <th>Organisasi</th>
                            <th>Kegiatan</th>
                            <th>Waktu Presensi</th>
                            <th>Status</th>
                            <th>Peran &amp; Poin</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($attendances as $att)
                            @php
                                $member = $att->member;
                                $memberUser = $member?->user;
                                $activity = $att->activity;
                                $catId = (int) ($activity?->activity_category_id ?? 0);
                                $currentRole = $att->participation_role ?? ParticipationRole::Peserta;
                                $estimatedPoints = $att->earnTransaction?->points
                                    ?? ($rulesMap[$catId][$currentRole->value] ?? 0);
                                $isOwnAttendance = $member?->user_id === $currentUserId;
                            @endphp
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold text-dark">{{ $memberUser?->name ?? 'Kader' }}</div>
                                    <div class="text-muted small">&#64;{{ $memberUser?->username ?? '-' }}</div>
                                </td>
                                <td>
                                    @if ($member?->organization)
                                        <x-status-badge :status="$member->organization" color="primary" />
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark small">{{ $activity?->title ?? '-' }}</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">{{ $activity?->category?->name ?? '-' }}</div>
                                </td>
                                <td class="small">
                                    <div>{{ $att->scanned_at?->format('d/m/Y H:i') }} WIB</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">{{ $att->method?->label() }}</div>
                                </td>
                                <td>
                                    @if ($att->status)
                                        <x-status-badge :status="$att->status" />
                                    @endif
                                </td>
                                <td>
                                    @if ($att->isPending() && ! $isOwnAttendance)
                                        <form id="approveForm-{{ $att->id }}"
                                              method="POST"
                                              action="{{ route($routePrefix . '.approve', $att) }}"
                                              data-confirm="Setujui presensi {{ $memberUser?->name }} pada kegiatan '{{ $activity?->title }}'?">
                                            @csrf
                                            @method('PATCH')
                                            <select name="participation_role"
                                                    class="form-select form-select-sm"
                                                    style="min-height: 34px; width: 170px;"
                                                    aria-label="Pilih peran partisipasi">
                                                @foreach (ParticipationRole::cases() as $r)
                                                    @php
                                                        $pts = $rulesMap[$catId][$r->value] ?? 0;
                                                    @endphp
                                                    <option value="{{ $r->value }}" @selected($currentRole === $r)>
                                                        {{ $r->label() }} (+{{ $pts }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @else
                                        <div class="small fw-semibold">{{ $currentRole->label() }}</div>
                                        @if ($att->isApproved())
                                            <div class="text-success small fw-bold">+{{ $estimatedPoints }} poin</div>
                                        @elseif ($att->isPending())
                                            <div class="text-muted small">(Est. +{{ $estimatedPoints }} poin)</div>
                                        @else
                                            <div class="text-muted small">0 poin</div>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        @if ($att->isPending())
                                            @if ($isOwnAttendance)
                                                <span class="badge bg-light text-muted border" title="Verifikasi oleh pengurus lain">Milik Anda</span>
                                            @else
                                                <button type="submit"
                                                        form="approveForm-{{ $att->id }}"
                                                        class="btn btn-success btn-sm"
                                                        data-loading-text="...">
                                                    <i class="bi bi-check-lg" aria-hidden="true"></i>
                                                    <span>Setujui</span>
                                                </button>
                                                <button type="button"
                                                        class="btn btn-outline-danger btn-sm"
                                                        data-reject-modal-trigger
                                                        data-action-url="{{ route($routePrefix . '.reject', $att) }}"
                                                        data-member-name="{{ $memberUser?->name ?? 'Kader' }}"
                                                        data-activity-title="{{ $activity?->title ?? 'Kegiatan' }}">
                                                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                                                    <span>Tolak</span>
                                                </button>
                                            @endif
                                        @endif
                                        <a href="{{ route($routePrefix . '.show', $att) }}" class="btn btn-light btn-sm">
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                            <span>Detail</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Kartu Mobile / Tablet --}}
            <div class="d-lg-none p-3">
                @foreach ($attendances as $att)
                    @php
                        $member = $att->member;
                        $memberUser = $member?->user;
                        $activity = $att->activity;
                        $catId = (int) ($activity?->activity_category_id ?? 0);
                        $currentRole = $att->participation_role ?? ParticipationRole::Peserta;
                        $estimatedPoints = $att->earnTransaction?->points
                            ?? ($rulesMap[$catId][$currentRole->value] ?? 0);
                        $isOwnAttendance = $member?->user_id === $currentUserId;
                    @endphp
                    <div class="pk-mobile-stack-item">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <div>
                                <div class="fw-bold text-dark">{{ $memberUser?->name ?? 'Kader' }}</div>
                                <div class="text-muted small">
                                    &#64;{{ $memberUser?->username ?? '-' }}
                                    @if ($member?->organization)
                                        &bull; {{ $member->organization->label() }}
                                    @endif
                                </div>
                            </div>
                            @if ($att->status)
                                <x-status-badge :status="$att->status" />
                            @endif
                        </div>

                        <div class="small text-muted mb-2">
                            <div class="fw-semibold text-dark">{{ $activity?->title ?? '-' }}</div>
                            <div>
                                {{ $att->scanned_at?->format('d/m/Y H:i') }} WIB &bull; {{ $att->method?->label() }}
                                &bull; Peran: <strong>{{ $currentRole->label() }}</strong>
                                @if ($att->isApproved())
                                    (<span class="text-success fw-bold">+{{ $estimatedPoints }} poin</span>)
                                @endif
                            </div>
                        </div>

                        @if ($att->isPending() && ! $isOwnAttendance)
                            <form method="POST"
                                  action="{{ route($routePrefix . '.approve', $att) }}"
                                  class="mb-2"
                                  data-confirm="Setujui presensi {{ $memberUser?->name }}?">
                                @csrf
                                @method('PATCH')
                                <div class="input-group input-group-sm">
                                    <select name="participation_role" class="form-select" aria-label="Pilih peran">
                                        @foreach (ParticipationRole::cases() as $r)
                                            @php
                                                $pts = $rulesMap[$catId][$r->value] ?? 0;
                                            @endphp
                                            <option value="{{ $r->value }}" @selected($currentRole === $r)>
                                                {{ $r->label() }} (+{{ $pts }} poin)
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-success">
                                        <i class="bi bi-check-lg" aria-hidden="true"></i> Setujui
                                    </button>
                                </div>
                            </form>
                        @endif

                        <div class="d-flex gap-2">
                            @if ($att->isPending() && ! $isOwnAttendance)
                                <button type="button"
                                        class="btn btn-outline-danger btn-sm flex-grow-1"
                                        data-reject-modal-trigger
                                        data-action-url="{{ route($routePrefix . '.reject', $att) }}"
                                        data-member-name="{{ $memberUser?->name ?? 'Kader' }}"
                                        data-activity-title="{{ $activity?->title ?? 'Kegiatan' }}">
                                    <i class="bi bi-x-lg" aria-hidden="true"></i> Tolak
                                </button>
                            @endif
                            <a href="{{ route($routePrefix . '.show', $att) }}" class="btn btn-light btn-sm flex-grow-1">
                                <i class="bi bi-eye" aria-hidden="true"></i> Detail
                            </a>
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

    {{-- SATU Modal Global Penolakan Presensi --}}
    <div class="modal fade" id="pkRejectAttendanceModal" tabindex="-1" aria-labelledby="pkRejectAttendanceModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form method="POST" action="" id="pkRejectAttendanceForm" novalidate>
                    @csrf
                    @method('PATCH')
                    <div class="modal-header border-bottom-0 pb-0">
                        <h2 class="modal-title h6 fw-bold text-danger" id="pkRejectAttendanceModalTitle">
                            Tolak Presensi Kader
                        </h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body py-3">
                        <p class="small text-muted mb-3" id="pkRejectAttendanceTargetInfo">
                            Tuliskan alasan penolakan presensi agar dapat diketahui oleh kader yang bersangkutan.
                        </p>
                        <div class="mb-0">
                            <label for="pkRejectReasonInput" class="form-label small fw-semibold">
                                Alasan Penolakan <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            <textarea id="pkRejectReasonInput"
                                      name="rejection_reason"
                                      rows="3"
                                      minlength="5"
                                      maxlength="500"
                                      class="form-control"
                                      placeholder="Minimal 5 karakter (contoh: Tidak hadir di lokasi saat verifikasi berlangsung)"
                                      required>{{ old('rejection_reason') }}</textarea>
                            <div class="form-text small">Wajib diisi (5 s.d. 500 karakter).</div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger btn-sm" data-loading-text="Menolak presensi...">
                            <i class="bi bi-x-circle" aria-hidden="true"></i>
                            <span>Tolak Presensi</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
