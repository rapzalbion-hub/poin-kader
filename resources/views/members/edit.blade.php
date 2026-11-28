@extends('layouts.app')

@section('title', 'Ubah Data Anggota')
@section('topbar_title', 'Ubah Data Anggota')

@section('content')
    @php
        $dashboardRoute = str_starts_with($routePrefix, 'admin.') ? route('admin.dashboard') : route('pengurus.dashboard');
    @endphp

    <x-page-header
        :title="'Ubah Anggota: ' . $memberUser->name"
        subtitle="Perbarui data akun dan profil keanggotaan kader."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => $dashboardRoute],
            ['label' => 'Data Anggota', 'url' => route($routePrefix . '.index')],
            ['label' => $memberUser->name, 'url' => route($routePrefix . '.show', $memberUser)],
            ['label' => 'Ubah'],
        ]">
        <x-slot:actions>
            <a href="{{ route($routePrefix . '.show', $memberUser) }}" class="btn btn-light">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Kembali ke Detail</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <form method="POST" action="{{ route($routePrefix . '.update', $memberUser) }}" enctype="multipart/form-data" novalidate>
            @csrf
            @method('PUT')

            @include('members._form', ['memberUser' => $memberUser])

            <hr class="my-4">
            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route($routePrefix . '.show', $memberUser) }}" class="btn btn-light">Batal</a>
                <button type="submit" class="btn btn-primary px-4" data-loading-text="Menyimpan perubahan...">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </x-card>
@endsection
