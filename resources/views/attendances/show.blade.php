@extends('layouts.app')

@section('title', 'Detail Presensi #' . $attendance->id)
@section('topbar_title', 'Detail Verifikasi Presensi')

@section('content')
    @php
        use App\Enums\ParticipationRole;

        $dashboardRoute = str_starts_with($routePrefix, 'admin.') ? route('admin.dashboard') : route('pengurus.dashboard');
        $activitiesRoutePrefix = str_starts_with($routePrefix, 'admin.') ? 'admin.activities' : 'pengurus.activities';

        $member = $attendance->member;
        $memberUser = $member?->user;
        $activity = $attendance->activity;
        $catId = (int) ($activity?->activity_category_id ?? 0);
        $currentRole = $attendance->participation_role ?? ParticipationRole::Peserta;
        $isOwnAttendance = $member?->user_id === auth()->id();
    @endphp

    <x-page-header
        :title="'Presensi: ' . ($memberUser?->name ?? 'Kader')"
        :subtitle="($activity?->title ?? 'Kegiatan') . ' • ' . ($attendance->scanned_at?->format('d-m-Y H:i') ?? '') . ' WIB'"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => $dashboardRoute],
            ['label' => 'Verifikasi Presensi', 'url' => route($routePrefix . '.index')],
            ['label' => 'Detail #' . $attendance->id],
        ]">
        <x-slot:actions>
            <a href="{{ route($routePrefix . '.index') }}" class="btn btn-light">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Kembali ke Daftar</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($periodWarning)
        <x-alert type="warning" :message="$periodWarning" :dismissible="false" class="mb-4" />
    @endif

    @if ($errors->any())
        <x-alert type="danger" :message="$errors->first()" :dismissible="false" class="mb-4" />
    @endif

    <div class="row g-4">
        {{-- Kolom Kiri: Data Presensi, Anggota & Kegiatan --}}
        <div class="col-12 col-lg-7">
            <x-card title="Rincian Kehadiran" icon="bi-person-check" class="mb-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-3 border-bottom">
                    <div>
                        <div class="fw-bold text-dark fs-5">{{ $memberUser?->name ?? '-' }}</div>
                        <div class="text-muted small">&#64;{{ $memberUser?->username ?? '-' }} &bull; NIA: {{ $member?->nia ?? '-' }}</div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        @if ($member?->organization)
                            <x-status-badge :status="$member->organization" color="primary" />
                        @endif
                        @if ($attendance->status)
                            <x-status-badge :status="$attendance->status" />
                        @endif
                    </div>
                </div>

                <dl class="row small gy-2 mb-0">
                    <dt class="col-sm-4 text-muted">Kegiatan</dt>
                    <dd class="col-sm-8 fw-semibold">
                        @if ($activity)
                            <a href="{{ route($activitiesRoutePrefix . '.show', $activity) }}" class="text-dark text-decoration-none">
                                {{ $activity->title }}
                            </a>
                        @else
                            -
                        @endif
                    </dd>

                    <dt class="col-sm-4 text-muted">Kategori Kegiatan</dt>
                    <dd class="col-sm-8">{{ $activity?->category?->name ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Tanggal Kegiatan</dt>
                    <dd class="col-sm-8">{{ $activity?->activity_date?->format('d-m-Y') ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Peran Partisipasi</dt>
                    <dd class="col-sm-8 fw-semibold">{{ $currentRole->label() }}</dd>

                    <dt class="col-sm-4 text-muted">Metode Presensi</dt>
                    <dd class="col-sm-8">{{ $attendance->method?->label() ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Sesi QR</dt>
                    <dd class="col-sm-8">
                        @if ($attendance->qrSession)
                            Sesi #{{ $attendance->qrSession->id }} ({{ $attendance->qrSession->opens_at?->format('d/m/Y H:i') }})
                        @else
                            -
                        @endif
                    </dd>

                    <dt class="col-sm-4 text-muted">Waktu Scan</dt>
                    <dd class="col-sm-8 fw-semibold">{{ $attendance->scanned_at?->format('d-m-Y H:i:s') }} WIB</dd>

                    <dt class="col-sm-4 text-muted">Alamat IP</dt>
                    <dd class="col-sm-8 font-monospace">{{ $attendance->ip_address ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Status Verifikasi</dt>
                    <dd class="col-sm-8">
                        @if ($attendance->status)
                            <x-status-badge :status="$attendance->status" />
                        @endif
                    </dd>

                    @if ($attendance->verified_at)
                        <dt class="col-sm-4 text-muted">Diverifikasi Oleh</dt>
                        <dd class="col-sm-8">{{ $attendance->verifier?->name ?? '-' }} ({{ $attendance->verified_at->format('d-m-Y H:i') }} WIB)</dd>
                    @endif

                    @if ($attendance->isRejected() && $attendance->rejection_reason)
                        <dt class="col-sm-4 text-danger">Alasan Penolakan</dt>
                        <dd class="col-sm-8 text-danger fw-semibold">{{ $attendance->rejection_reason }}</dd>
                    @endif
                </dl>
            </x-card>

            @if ($attendance->earnTransaction)
                <x-card title="Transaksi Poin Tercatat (EARN)" icon="bi-coin">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold text-dark">{{ $attendance->earnTransaction->description }}</div>
                            <div class="text-muted small">
                                Waktu Transaksi: {{ $attendance->earnTransaction->occurred_at?->format('d-m-Y H:i') }} WIB
                            </div>
                        </div>
                        <div class="h4 fw-bold text-success mb-0">
                            +{{ number_format($attendance->earnTransaction->points, 0, ',', '.') }} Poin
                        </div>
                    </div>
                </x-card>
            @endif
        </div>

        {{-- Kolom Kanan: Panel Tindakan Verifikasi --}}
        <div class="col-12 col-lg-5">
            <x-card title="Tindakan Verifikasi" icon="bi-shield-check">
                @if ($isOwnAttendance)
                    <x-alert
                        type="info"
                        message="Ini adalah data presensi milik Anda sendiri. Verifikasi harus dilakukan oleh pengurus lain atau Admin Utama."
                        :dismissible="false" />
                @elseif ($attendance->isPending())
                    <form method="POST"
                          action="{{ route($routePrefix . '.approve', $attendance) }}"
                          class="mb-3"
                          data-confirm="Setujui presensi {{ $memberUser?->name }} dan berikan poin keaktifan?">
                        @csrf
                        @method('PATCH')

                        <div class="mb-3">
                            <label for="participation_role" class="form-label small fw-semibold">
                                Peran Partisipasi &amp; Poin
                            </label>
                            <select id="participation_role" name="participation_role" class="form-select">
                                @foreach (ParticipationRole::cases() as $r)
                                    @php
                                        $pts = $rulesMap[$catId][$r->value] ?? 0;
                                    @endphp
                                    <option value="{{ $r->value }}" @selected($currentRole === $r)>
                                        {{ $r->label() }} (+{{ $pts }} Poin)
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text small">
                                Poin dihitung otomatis berdasarkan aturan poin aktif untuk kategori <strong>{{ $activity?->category?->name ?? '-' }}</strong>.
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success w-100" data-loading-text="Menyetujui presensi...">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                            <span>Setujui Presensi</span>
                        </button>
                    </form>

                    <hr>

                    <button type="button"
                            class="btn btn-outline-danger w-100"
                            data-reject-modal-trigger
                            data-action-url="{{ route($routePrefix . '.reject', $attendance) }}"
                            data-member-name="{{ $memberUser?->name ?? 'Kader' }}"
                            data-activity-title="{{ $activity?->title ?? 'Kegiatan' }}">
                        <i class="bi bi-x-circle" aria-hidden="true"></i>
                        <span>Tolak Presensi...</span>
                    </button>
                @elseif ($attendance->isRejected())
                    <p class="text-muted small mb-3">
                        Presensi ini telah <strong>Ditolak</strong>. Jika penolakan dilakukan karena kekeliruan, Anda dapat membuka kembali presensi ini ke status <strong>Menunggu</strong>.
                    </p>

                    <form method="POST"
                          action="{{ route($routePrefix . '.reopen', $attendance) }}"
                          data-confirm="Buka kembali presensi {{ $memberUser?->name }} menjadi Menunggu Verifikasi?">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-outline-primary w-100" data-loading-text="Membuka kembali...">
                            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                            <span>Buka Kembali Presensi</span>
                        </button>
                    </form>
                @else
                    <p class="text-muted small mb-0">
                        Presensi ini telah <strong>Disetujui</strong> dan poin keaktifan telah masuk ke buku besar kader.
                    </p>
                @endif
            </x-card>
        </div>
    </div>

    {{-- Modal Global Penolakan Presensi --}}
    <div class="modal fade" id="pkRejectAttendanceModal" tabindex="-1" aria-labelledby="pkRejectAttendanceModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form method="POST" action="{{ route($routePrefix . '.reject', $attendance) }}" id="pkRejectAttendanceForm" novalidate>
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
                                      placeholder="Minimal 5 karakter"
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
