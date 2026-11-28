@extends('layouts.app')

@section('title', 'Tambah Pengurus')
@section('topbar_title', 'Tambah Pengurus')

@section('content')
    <x-page-header
        title="Tambah Pengurus Baru"
        subtitle="Buat akun pengurus operasional beserta profil jabatannya di Ranting Nglarangan."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
            ['label' => 'Manajemen Pengurus', 'url' => route('admin.pengurus.index')],
            ['label' => 'Tambah Pengurus'],
        ]">
        <x-slot:actions>
            <a href="{{ route('admin.pengurus.index') }}" class="btn btn-light">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Kembali</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <form method="POST" action="{{ route('admin.pengurus.store') }}" novalidate>
            @csrf

            @include('admin.pengurus._form')

            <hr class="my-4">
            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('admin.pengurus.index') }}" class="btn btn-light">Batal</a>
                <button type="submit" class="btn btn-primary px-4" data-loading-text="Menyimpan pengurus...">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    <span>Simpan Pengurus</span>
                </button>
            </div>
        </form>
    </x-card>
@endsection
