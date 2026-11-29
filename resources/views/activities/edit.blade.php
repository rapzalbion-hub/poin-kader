@extends('layouts.app')

@section('title', 'Ubah Kegiatan — ' . $activity->title)
@section('topbar_title', 'Ubah Kegiatan')

@section('content')
    @php
        $dashboardRoute = str_starts_with($routePrefix, 'admin.') ? route('admin.dashboard') : route('pengurus.dashboard');
    @endphp

    <x-page-header
        :title="'Ubah Kegiatan: ' . $activity->title"
        subtitle="Perbarui informasi, jadwal, atau poster kegiatan."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => $dashboardRoute],
            ['label' => 'Kegiatan', 'url' => route($routePrefix . '.index')],
            ['label' => $activity->title, 'url' => route($routePrefix . '.show', $activity)],
            ['label' => 'Ubah'],
        ]">
        <x-slot:actions>
            <a href="{{ route($routePrefix . '.show', $activity) }}" class="btn btn-light">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Kembali ke Detail</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <form method="POST" action="{{ route($routePrefix . '.update', $activity) }}" enctype="multipart/form-data" novalidate>
            @csrf
            @method('PUT')

            @include('activities._form', [
                'activity' => $activity,
                'hasHistory' => $hasHistory,
                'seatsTaken' => $seatsTaken,
            ])

            <hr class="my-4">
            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route($routePrefix . '.show', $activity) }}" class="btn btn-light">Batal</a>
                <button type="submit" class="btn btn-primary px-4" data-loading-text="Menyimpan perubahan...">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </x-card>
@endsection
