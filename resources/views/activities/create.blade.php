@extends('layouts.app')

@section('title', 'Buat Kegiatan Baru')
@section('topbar_title', 'Buat Kegiatan Baru')

@section('content')
    @php
        $dashboardRoute = str_starts_with($routePrefix, 'admin.') ? route('admin.dashboard') : route('pengurus.dashboard');
    @endphp

    <x-page-header
        title="Buat Kegiatan Baru"
        subtitle="Tambahkan jadwal kegiatan baru untuk kader IPNU & IPPNU Ranting Nglarangan."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => $dashboardRoute],
            ['label' => 'Kegiatan', 'url' => route($routePrefix . '.index')],
            ['label' => 'Buat Kegiatan'],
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

            @include('activities._form')

            <hr class="my-4">
            <div class="d-flex flex-wrap justify-content-end gap-2">
                <a href="{{ route($routePrefix . '.index') }}" class="btn btn-light">Batal</a>

                {{-- Tombol "Simpan sebagai Draft" diletakkan PERTAMA di DOM agar tekan Enter = draft --}}
                <button type="submit"
                        name="submit_action"
                        value="draft"
                        class="btn btn-outline-primary px-4"
                        data-loading-text="Menyimpan draft...">
                    <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
                    <span>Simpan sebagai Draft</span>
                </button>

                <button type="submit"
                        name="submit_action"
                        value="publish"
                        class="btn btn-primary px-4"
                        data-loading-text="Mempublikasikan...">
                    <i class="bi bi-send-check-fill" aria-hidden="true"></i>
                    <span>Simpan dan Publikasikan</span>
                </button>
            </div>
        </form>
    </x-card>
@endsection
