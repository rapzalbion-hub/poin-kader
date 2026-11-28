@extends('layouts.app')

@section('title', 'Manajemen Anggota')
@section('topbar_title', 'Manajemen Anggota')

@section('content')
    @php
        $dashboardRoute = str_starts_with($routePrefix, 'admin.') ? route('admin.dashboard') : route('pengurus.dashboard');
    @endphp

    <x-page-header
        title="Data Anggota Kader"
        subtitle="Kelola akun dan profil keanggotaan kader IPNU & IPPNU Ranting Nglarangan."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => $dashboardRoute],
            ['label' => 'Data Anggota'],
        ]">
        <x-slot:actions>
            <a href="{{ route($routePrefix . '.create') }}" class="btn btn-primary">
                <i class="bi bi-person-plus-fill" aria-hidden="true"></i>
                <span>Tambah Anggota</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    {{-- Filter & Pencarian --}}
    <x-card class="mb-4" bodyClass="p-3">
        <form method="GET" action="{{ route($routePrefix . '.index') }}" class="row g-2 align-items-center" data-no-loading>
            <div class="col-12 col-lg-5">
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted">
                        <i class="bi bi-search" aria-hidden="true"></i>
                    </span>
                    <input type="text"
                           name="q"
                           value="{{ $filters['q'] }}"
                           class="form-control"
                           placeholder="Cari nama, username, NIA, atau email..."
                           aria-label="Cari anggota">
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <select name="organization" class="form-select" aria-label="Filter organisasi">
                    <option value="">Semua Organisasi</option>
                    <option value="IPNU" @selected($filters['organization'] === 'IPNU')>IPNU</option>
                    <option value="IPPNU" @selected($filters['organization'] === 'IPPNU')>IPPNU</option>
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <select name="status" class="form-select" aria-label="Filter status akun">
                    <option value="">Semua Status</option>
                    <option value="active" @selected($filters['status'] === 'active')>Aktif</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>Nonaktif</option>
                </select>
            </div>
            <div class="col-12 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="bi bi-funnel" aria-hidden="true"></i>
                    <span>Terapkan</span>
                </button>
                @if ($filters['q'] !== '' || $filters['organization'] !== '' || $filters['status'] !== '')
                    <a href="{{ route($routePrefix . '.index') }}" class="btn btn-light" title="Reset filter">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                    </a>
                @endif
            </div>
        </form>
    </x-card>

    {{-- Daftar Anggota --}}
    <x-card bodyClass="p-0">
        @if ($membersList->isEmpty())
            <x-empty-state
                icon="bi-people"
                title="Belum Ada Data Anggota"
                message="Tidak ada anggota yang sesuai dengan filter pencarian atau belum ada anggota yang didaftarkan.">
                <a href="{{ route($routePrefix . '.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-person-plus-fill" aria-hidden="true"></i>
                    <span>Tambah Anggota Baru</span>
                </a>
            </x-empty-state>
        @else
            {{-- Tabel Desktop --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Nama &amp; NIA</th>
                            <th>Username</th>
                            <th>Organisasi</th>
                            <th>L/P</th>
                            <th>Tgl Bergabung</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($membersList as $item)
                            @php
                                $m = $item->member;
                                $initial = mb_strtoupper(mb_substr($item->name, 0, 1));
                            @endphp
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-2">
                                        @if ($m?->photo_path)
                                            <img src="{{ asset('storage/' . $m->photo_path) }}"
                                                 alt="Foto {{ $item->name }}"
                                                 class="rounded-circle border object-fit-cover flex-shrink-0"
                                                 style="width: 36px; height: 36px;">
                                        @else
                                            <span class="pk-user-avatar" aria-hidden="true">{{ $initial }}</span>
                                        @endif
                                        <div>
                                            <div class="fw-semibold text-dark">{{ $item->name }}</div>
                                            <div class="text-muted small">NIA: {{ $m?->nia ?? '-' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>&#64;{{ $item->username }}</td>
                                <td>
                                    @if ($m?->organization)
                                        <x-status-badge :status="$m->organization" color="primary" />
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>{{ $m?->gender?->value ?? '-' }}</td>
                                <td class="small text-muted">{{ $m?->join_date?->format('d/m/Y') ?? '-' }}</td>
                                <td>
                                    @if ($item->is_active)
                                        <span class="pk-badge pk-badge-success">Aktif</span>
                                    @else
                                        <span class="pk-badge pk-badge-danger">Nonaktif</span>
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
                                        <a href="{{ route($routePrefix . '.edit', $item) }}"
                                           class="btn btn-light btn-sm"
                                           title="Ubah">
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                            <span class="d-none d-xl-inline">Ubah</span>
                                        </a>
                                        <form method="POST"
                                              action="{{ route($routePrefix . '.toggle-status', $item) }}"
                                              class="d-inline"
                                              data-confirm="{{ $item->is_active ? "Nonaktifkan akun anggota {$item->name}?" : "Aktifkan kembali akun anggota {$item->name}?" }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="btn btn-sm {{ $item->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                                    data-loading-text="...">
                                                <i class="bi {{ $item->is_active ? 'bi-person-slash' : 'bi-person-check' }}" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Kartu Mobile --}}
            <div class="d-md-none p-3">
                @foreach ($membersList as $item)
                    @php
                        $m = $item->member;
                    @endphp
                    <div class="pk-mobile-stack-item">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <div>
                                <div class="fw-bold text-dark">{{ $item->name }}</div>
                                <div class="text-muted small">&#64;{{ $item->username }} &bull; NIA: {{ $m?->nia ?? '-' }}</div>
                            </div>
                            @if ($item->is_active)
                                <span class="pk-badge pk-badge-success">Aktif</span>
                            @else
                                <span class="pk-badge pk-badge-danger">Nonaktif</span>
                            @endif
                        </div>

                        <div class="small text-muted mb-3">
                            Organisasi: <strong>{{ $m?->organization?->label() ?? '-' }}</strong>
                            &bull; Gender: <strong>{{ $m?->gender?->label() ?? '-' }}</strong>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route($routePrefix . '.show', $item) }}" class="btn btn-light btn-sm flex-grow-1">
                                <i class="bi bi-eye" aria-hidden="true"></i> Detail
                            </a>
                            <a href="{{ route($routePrefix . '.edit', $item) }}" class="btn btn-light btn-sm flex-grow-1">
                                <i class="bi bi-pencil" aria-hidden="true"></i> Ubah
                            </a>
                            <form method="POST"
                                  action="{{ route($routePrefix . '.toggle-status', $item) }}"
                                  data-confirm="{{ $item->is_active ? "Nonaktifkan akun anggota {$item->name}?" : "Aktifkan kembali akun anggota {$item->name}?" }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sm {{ $item->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                    {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($membersList->hasPages())
                <div class="px-4 py-3 border-top">
                    {{ $membersList->links() }}
                </div>
            @endif
        @endif
    </x-card>
@endsection
