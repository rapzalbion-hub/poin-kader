@extends('layouts.app')

@section('title', 'Daftar Kegiatan')
@section('topbar_title', 'Daftar Kegiatan')

@section('content')
    <x-page-header
        title="Daftar Kegiatan Kader"
        :subtitle="$memberOrganization
            ? 'Jadwal dan riwayat kegiatan untuk kader ' . $memberOrganization->label() . ' dan gabungan Ranting Nglarangan.'
            : 'Jadwal dan riwayat kegiatan gabungan IPNU & IPPNU Ranting Nglarangan.'" />

    {{-- Tab Navigasi: Mendatang vs Riwayat --}}
    <ul class="nav nav-pills gap-2 mb-3">
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'upcoming' ? 'active fw-semibold' : 'bg-white border text-dark' }}"
               href="{{ route('anggota.activities.index', array_filter(['tab' => 'upcoming', 'q' => $filters['q'], 'category_id' => $filters['category_id']])) }}">
                <i class="bi bi-calendar-event me-1" aria-hidden="true"></i>
                <span>Kegiatan Mendatang</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'history' ? 'active fw-semibold' : 'bg-white border text-dark' }}"
               href="{{ route('anggota.activities.index', array_filter(['tab' => 'history', 'q' => $filters['q'], 'category_id' => $filters['category_id']])) }}">
                <i class="bi bi-clock-history me-1" aria-hidden="true"></i>
                <span>Riwayat Kegiatan</span>
            </a>
        </li>
    </ul>

    {{-- Pencarian & Filter Kategori --}}
    <x-card class="mb-4" bodyClass="p-3">
        <form method="GET" action="{{ route('anggota.activities.index') }}" class="row g-2 align-items-center" data-no-loading>
            <input type="hidden" name="tab" value="{{ $tab }}">

            <div class="col-12 col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted">
                        <i class="bi bi-search" aria-hidden="true"></i>
                    </span>
                    <input type="text"
                           name="q"
                           value="{{ $filters['q'] }}"
                           class="form-control"
                           placeholder="Cari judul atau lokasi kegiatan..."
                           aria-label="Cari kegiatan">
                </div>
            </div>

            <div class="col-12 col-sm-6 col-md-3">
                <select name="category_id" class="form-select" aria-label="Filter kategori">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((string) $filters['category_id'] === (string) $cat->id)>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-sm-6 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="bi bi-funnel" aria-hidden="true"></i>
                    <span>Cari</span>
                </button>
                @if ($filters['q'] !== '' || $filters['category_id'] !== '')
                    <a href="{{ route('anggota.activities.index', ['tab' => $tab]) }}" class="btn btn-light" title="Reset filter">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                    </a>
                @endif
            </div>
        </form>
    </x-card>

    {{-- Daftar Kartu Kegiatan --}}
    @if ($activities->isEmpty())
        <x-card>
            <x-empty-state
                icon="bi-calendar2-x"
                :title="$tab === 'history' ? 'Belum Ada Riwayat Kegiatan' : 'Belum Ada Kegiatan Mendatang'"
                :message="$tab === 'history'
                    ? 'Belum ada riwayat kegiatan lampau yang sesuai dengan pencarian Anda.'
                    : 'Saat ini belum ada jadwal kegiatan mendatang yang dipublikasikan.'" />
        </x-card>
    @else
        <div class="row g-3">
            @foreach ($activities as $item)
                @php
                    $startTime = $item->start_time ? substr((string) $item->start_time, 0, 5) : '-';
                    $endTime = $item->end_time ? substr((string) $item->end_time, 0, 5) : null;
                @endphp
                <div class="col-12 col-md-6">
                    <x-card class="h-100" bodyClass="p-3 p-sm-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <span class="pk-badge pk-badge-secondary">
                                    <i class="bi bi-tag" aria-hidden="true"></i>
                                    <span>{{ $item->category?->name ?? 'Kegiatan' }}</span>
                                </span>
                                @if ($item->status)
                                    <x-status-badge :status="$item->status" />
                                @endif
                            </div>

                            <h2 class="h6 fw-bold mb-2">
                                <a href="{{ route('anggota.activities.show', $item) }}" class="text-dark text-decoration-none">
                                    {{ $item->title }}
                                </a>
                            </h2>

                            <div class="small text-muted d-flex flex-column gap-1 mb-3">
                                <div>
                                    <i class="bi bi-calendar3 me-1 text-success" aria-hidden="true"></i>
                                    <strong>{{ $item->activity_date?->format('d-m-Y') }}</strong>
                                    &bull; {{ $startTime }}{{ $endTime ? ' - ' . $endTime : '' }} WIB
                                </div>
                                <div>
                                    <i class="bi bi-geo-alt me-1 text-success" aria-hidden="true"></i>
                                    <span>{{ $item->location }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                            <div>
                                @if ($item->target_organization)
                                    <x-status-badge :status="$item->target_organization" color="info" />
                                @endif
                            </div>
                            <a href="{{ route('anggota.activities.show', $item) }}" class="btn btn-outline-primary btn-sm">
                                <span>Lihat Detail</span>
                                <i class="bi bi-arrow-right-short" aria-hidden="true"></i>
                            </a>
                        </div>
                    </x-card>
                </div>
            @endforeach
        </div>

        @if ($activities->hasPages())
            <div class="mt-4">
                {{ $activities->links() }}
            </div>
        @endif
    @endif
@endsection
