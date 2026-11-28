@extends('layouts.app')

@section('title', 'Tambah Anggota')
@section('topbar_title', 'Tambah Anggota')

@section('content')
    @php
        $dashboardRoute = str_starts_with($routePrefix, 'admin.') ? route('admin.dashboard') : route('pengurus.dashboard');
    @endphp

    <x-page-header
        title="Tambah Anggota Baru"
        subtitle="Daftarkan akun kader anggota IPNU atau IPPNU Ranting Nglarangan."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => $dashboardRoute],
            ['label' => 'Data Anggota', 'url' => route($routePrefix . '.index')],
            ['label' => 'Tambah Anggota'],
        ]">
        <x-slot:actions>
            <a href="{{ route($routePrefix . '.index') }}" class="btn btn-light">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Kembali</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <form method="POST" action="{{ route($routePrefix . '.store') }}" enctype="multipart/form-data" novalidate>
            @csrf

            @include('members._form')

            <hr class="my-4">
            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route($routePrefix . '.index') }}" class="btn btn-light">Batal</a>
                <button type="submit" class="btn btn-primary px-4" data-loading-text="Menyimpan anggota...">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    <span>Simpan Anggota</span>
                </button>
            </div>
        </form>
    </x-card>
@endsection
