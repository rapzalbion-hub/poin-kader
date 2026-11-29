@extends('layouts.app')

@section('title', 'Manajemen Kegiatan')
@section('topbar_title', 'Manajemen Kegiatan')

@section('content')
    @php
        $dashboardRoute = str_starts_with($routePrefix, 'admin.') ? route('admin.dashboard') : route('pengurus.dashboard');
        $hasActiveFilter = $filters['q'] !== ''
            || $filters['category_id'] !== ''
            || $filters['status'] !== ''
            || $filters['target_organization'] !== ''
            || $filters['date_from'] !== ''
            || $filters['date_to'] !== '';
    @endphp

    <x-page-header
        title="Manajemen Kegiatan"
        subtitle="Kelola jadwal kegiatan, kategori, sasaran organisasi, dan status pelaksanaan."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => $dashboardRoute],
            ['label' => 'Kegiatan'],
        ]">
        <x-slot:actions>
            <a href="{{ route($routePrefix . '.create') }}" class="btn btn-primary">
                <i class="bi bi-calendar-plus-fill" aria-hidden="true"></i>
                <span>Buat Kegiatan</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->any())
        <x-alert type="danger" :message="$errors->first()" :dismissible="false" class="mb-3" />
    @endif

    {{-- Filter & Pencarian --}}
    <x-card class="mb-4" bodyClass="p-3">
        <form method="GET" action="{{ route($routePrefix . '.index') }}" class="row g-2 align-items-end" data-no-loading>
            <div class="col-12 col-lg-4">
                <label for="filter_q" class="form-label small fw-semibold mb-1">Pencarian</label>
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted">
                        <i class="bi bi-search" aria-hidden="true"></i>
                    </span>
                    <input type="text"
                           id="filter_q"
                           name="q"
                           value="{{ $filters['q'] }}"
                           class="form-control"
                           placeholder="Cari judul, lokasi, penyelenggara...">
                </div>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <label for="filter_category" class="form-label small fw-semibold mb-1">Kategori</label>
                <select id="filter_category" name="category_id" class="form-select">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((string) $filters['category_id'] === (string) $cat->id)>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <label for="filter_status" class="form-label small fw-semibold mb-1">Status</label>
                <select id="filter_status" name="status" class="form-select">
                    <option value="">Semua Status</option>
                    @foreach (\App\Enums\ActivityStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected($filters['status'] === $st->value)>
                            {{ $st->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <label for="filter_target" class="form-label small fw-semibold mb-1">Sasaran</label>
                <select id="filter_target" name="target_organization" class="form-select">
                    <option value="">Semua Sasaran</option>
                    @foreach (\App\Enums\TargetOrganization::cases() as $to)
                        <option value="{{ $to->value }}" @selected($filters['target_organization'] === $to->value)>
                            {{ $to->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <label for="filter_date_from" class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date"
                       id="filter_date_from"
                       name="date_from"
                       value="{{ $filters['date_from'] }}"
                       class="form-control">
            </div>

            <div class="col-6 col-md-4 col-lg-2">
                <label for="filter_date_to" class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date"
                       id="filter_date_to"
                       name="date_to"
                       value="{{ $filters['date_to'] }}"
                       class="form-control">
            </div>

            <div class="col-6 col-md-4 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="bi bi-funnel" aria-hidden="true"></i>
                    <span>Terapkan</span>
                </button>
                @if ($hasActiveFilter)
                    <a href="{{ route($routePrefix . '.index') }}" class="btn btn-light" title="Reset filter">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                    </a>
                @endif
            </div>
        </form>
    </x-card>

    {{-- Daftar Kegiatan --}}
    <x-card bodyClass="p-0">
        @if ($activities->isEmpty())
            <x-empty-state
                icon="bi-calendar2-week"
                title="Belum Ada Data Kegiatan"
                message="Tidak ada kegiatan yang sesuai dengan filter atau belum ada kegiatan yang dijadwalkan.">
                <a href="{{ route($routePrefix . '.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-calendar-plus-fill" aria-hidden="true"></i>
                    <span>Buat Kegiatan Baru</span>
                </a>
            </x-empty-state>
        @else
            {{-- Tabel Desktop --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Kegiatan &amp; Lokasi</th>
                            <th>Kategori</th>
                            <th>Tanggal &amp; Waktu</th>
                            <th>Sasaran</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($activities as $item)
                            @php
                                $startTime = $item->start_time ? substr((string) $item->start_time, 0, 5) : '-';
                                $endTime = $item->end_time ? substr((string) $item->end_time, 0, 5) : null;
                            @endphp
                            <tr>
                                <td class="ps-4">
                                    <a href="{{ route($routePrefix . '.show', $item) }}" class="fw-semibold text-dark text-decoration-none d-block">
                                        {{ $item->title }}
                                    </a>
                                    <div class="text-muted small">
                                        <i class="bi bi-geo-alt me-1" aria-hidden="true"></i>{{ $item->location }}
                                        @if ($item->organizer)
                                            &bull; {{ $item->organizer }}
                                        @endif
                                    </div>
                                </td>
                                <td class="small">{{ $item->category?->name ?? '-' }}</td>
                                <td class="small">
                                    <div class="fw-semibold text-dark">{{ $item->activity_date?->format('d/m/Y') }}</div>
                                    <div class="text-muted">
                                        {{ $startTime }}{{ $endTime ? ' - ' . $endTime : '' }} WIB
                                    </div>
                                </td>
                                <td>
                                    @if ($item->target_organization)
                                        <x-status-badge :status="$item->target_organization" color="info" />
                                    @endif
                                </td>
                                <td>
                                    @if ($item->status)
                                        <x-status-badge :status="$item->status" />
                                    @endif
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <a href="{{ route($routePrefix . '.show', $item) }}"
                                           class="btn btn-light btn-sm"
                                           title="Detail">
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                            <span class="d-none d-xl-inline">Detail</span>
                                        </a>
                                        @if ($item->status?->isEditable())
                                            <a href="{{ route($routePrefix . '.edit', $item) }}"
                                               class="btn btn-light btn-sm"
                                               title="Ubah">
                                                <i class="bi bi-pencil" aria-hidden="true"></i>
                                                <span class="d-none d-xl-inline">Ubah</span>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Kartu Bertumpuk Mobile --}}
            <div class="d-md-none p-3">
                @foreach ($activities as $item)
                    @php
                        $startTime = $item->start_time ? substr((string) $item->start_time, 0, 5) : '-';
                        $endTime = $item->end_time ? substr((string) $item->end_time, 0, 5) : null;
                    @endphp
                    <div class="pk-mobile-stack-item">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <a href="{{ route($routePrefix . '.show', $item) }}" class="fw-bold text-dark text-decoration-none">
                                {{ $item->title }}
                            </a>
                            @if ($item->status)
                                <x-status-badge :status="$item->status" />
                            @endif
                        </div>

                        <div class="small text-muted mb-2">
                            <div>
                                <i class="bi bi-tag me-1" aria-hidden="true"></i>{{ $item->category?->name ?? '-' }}
                            </div>
                            <div>
                                <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>{{ $item->activity_date?->format('d/m/Y') }}
                                &bull; {{ $startTime }}{{ $endTime ? ' - ' . $endTime : '' }} WIB
                            </div>
                            <div>
                                <i class="bi bi-geo-alt me-1" aria-hidden="true"></i>{{ $item->location }}
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center gap-2 mt-2">
                            <div>
                                @if ($item->target_organization)
                                    <x-status-badge :status="$item->target_organization" color="info" />
                                @endif
                            </div>
                            <div class="d-flex gap-1">
                                <a href="{{ route($routePrefix . '.show', $item) }}" class="btn btn-light btn-sm">
                                    <i class="bi bi-eye" aria-hidden="true"></i> Detail
                                </a>
                                @if ($item->status?->isEditable())
                                    <a href="{{ route($routePrefix . '.edit', $item) }}" class="btn btn-light btn-sm">
                                        <i class="bi bi-pencil" aria-hidden="true"></i> Ubah
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($activities->hasPages())
                <div class="px-4 py-3 border-top">
                    {{ $activities->links() }}
                </div>
            @endif
        @endif
    </x-card>
@endsection
