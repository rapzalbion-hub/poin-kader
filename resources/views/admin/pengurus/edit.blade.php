@extends('layouts.app')

@section('title', 'Ubah Data Pengurus')
@section('topbar_title', 'Ubah Data Pengurus')

@section('content')
    <x-page-header
        :title="'Ubah Pengurus: ' . $pengurus->name"
        subtitle="Perbarui informasi akun dan jabatan kepengurusan."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
            ['label' => 'Manajemen Pengurus', 'url' => route('admin.pengurus.index')],
            ['label' => $pengurus->name, 'url' => route('admin.pengurus.show', $pengurus)],
            ['label' => 'Ubah'],
        ]">
        <x-slot:actions>
            <a href="{{ route('admin.pengurus.show', $pengurus) }}" class="btn btn-light">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Kembali ke Detail</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <form method="POST" action="{{ route('admin.pengurus.update', $pengurus) }}" novalidate>
            @csrf
            @method('PUT')

            @include('admin.pengurus._form', ['pengurus' => $pengurus])

            <hr class="my-4">
            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('admin.pengurus.show', $pengurus) }}" class="btn btn-light">Batal</a>
                <button type="submit" class="btn btn-primary px-4" data-loading-text="Menyimpan perubahan...">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </x-card>
@endsection
