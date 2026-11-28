@extends('layouts.app')

@section('title', 'Manajemen Pengurus')
@section('topbar_title', 'Manajemen Pengurus')

@section('content')
    <x-page-header
        title="Manajemen Pengurus"
        subtitle="Kelola akun dan jabatan pengurus operasional IPNU & IPPNU Ranting Nglarangan."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
            ['label' => 'Manajemen Pengurus'],
        ]">
        <x-slot:actions>
            <a href="{{ route('admin.pengurus.create') }}" class="btn btn-primary">
                <i class="bi bi-person-plus-fill" aria-hidden="true"></i>
                <span>Tambah Pengurus</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    {{-- Filter & Pencarian --}}
    <x-card class="mb-4" bodyClass="p-3">
        <form method="GET" action="{{ route('admin.pengurus.index') }}" class="row g-2 align-items-center" data-no-loading>
            <div class="col-12 col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted">
                        <i class="bi bi-search" aria-hidden="true"></i>
                    </span>
                    <input type="text"
                           name="q"
                           value="{{ $filters['q'] }}"
                           class="form-control"
                           placeholder="Cari nama, username, email, atau jabatan..."
                           aria-label="Cari pengurus">
                </div>
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <select name="status" class="form-select" aria-label="Filter status akun">
                    <option value="">Semua Status</option>
                    <option value="active" @selected($filters['status'] === 'active')>Aktif</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>Nonaktif</option>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="bi bi-funnel" aria-hidden="true"></i>
                    <span>Terapkan</span>
                </button>
                @if ($filters['q'] !== '' || $filters['status'] !== '')
                    <a href="{{ route('admin.pengurus.index') }}" class="btn btn-light" title="Reset filter">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                    </a>
                @endif
            </div>
        </form>
    </x-card>

    {{-- Daftar Pengurus --}}
    <x-card bodyClass="p-0">
        @if ($pengurusList->isEmpty())
            <x-empty-state
                icon="bi-person-badge"
                title="Belum Ada Data Pengurus"
                message="Tidak ada akun pengurus yang sesuai dengan pencarian atau belum ada pengurus yang didaftarkan.">
                <a href="{{ route('admin.pengurus.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-person-plus-fill" aria-hidden="true"></i>
                    <span>Tambah Pengurus Baru</span>
                </a>
            </x-empty-state>
        @else
            {{-- Tabel Desktop --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Nama &amp; Kontak</th>
                            <th>Username</th>
                            <th>Jabatan</th>
                            <th>Organisasi</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pengurusList as $item)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold text-dark">{{ $item->name }}</div>
                                    <div class="text-muted small">{{ $item->email ?? $item->phone ?? '-' }}</div>
                                </td>
                                <td>
                                    <span class="text-dark">&#64;{{ $item->username }}</span>
                                </td>
                                <td>{{ $item->member?->position ?? '-' }}</td>
                                <td>
                                    @if ($item->member?->organization)
                                        <x-status-badge :status="$item->member->organization" color="primary" />
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($item->is_active)
                                        <span class="pk-badge pk-badge-success">Aktif</span>
                                    @else
                                        <span class="pk-badge pk-badge-danger">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <a href="{{ route('admin.pengurus.show', $item) }}"
                                           class="btn btn-light btn-sm"
                                           title="Detail">
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                            <span class="d-none d-xl-inline">Detail</span>
                                        </a>
                                        <a href="{{ route('admin.pengurus.edit', $item) }}"
                                           class="btn btn-light btn-sm"
                                           title="Ubah">
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                            <span class="d-none d-xl-inline">Ubah</span>
                                        </a>
                                        <form method="POST"
                                              action="{{ route('admin.pengurus.toggle-status', $item) }}"
                                              class="d-inline"
                                              data-confirm="{{ $item->is_active ? "Nonaktifkan akun pengurus {$item->name}? Sesi aktif pengurus ini akan dihentikan." : "Aktifkan kembali akun pengurus {$item->name}?" }}">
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
                @foreach ($pengurusList as $item)
                    <div class="pk-mobile-stack-item">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <div>
                                <div class="fw-bold text-dark">{{ $item->name }}</div>
                                <div class="text-muted small">&#64;{{ $item->username }}</div>
                            </div>
                            @if ($item->is_active)
                                <span class="pk-badge pk-badge-success">Aktif</span>
                            @else
                                <span class="pk-badge pk-badge-danger">Nonaktif</span>
                            @endif
                        </div>

                        <div class="small text-muted mb-3">
                            Jabatan: <strong>{{ $item->member?->position ?? '-' }}</strong>
                            &bull; Organisasi: <strong>{{ $item->member?->organization?->label() ?? '-' }}</strong>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('admin.pengurus.show', $item) }}" class="btn btn-light btn-sm flex-grow-1">
                                <i class="bi bi-eye" aria-hidden="true"></i> Detail
                            </a>
                            <a href="{{ route('admin.pengurus.edit', $item) }}" class="btn btn-light btn-sm flex-grow-1">
                                <i class="bi bi-pencil" aria-hidden="true"></i> Ubah
                            </a>
                            <form method="POST"
                                  action="{{ route('admin.pengurus.toggle-status', $item) }}"
                                  data-confirm="{{ $item->is_active ? "Nonaktifkan akun pengurus {$item->name}?" : "Aktifkan kembali akun pengurus {$item->name}?" }}">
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

            @if ($pengurusList->hasPages())
                <div class="px-4 py-3 border-top">
                    {{ $pengurusList->links() }}
                </div>
            @endif
        @endif
    </x-card>
@endsection
