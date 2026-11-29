@php
    $isEdit = isset($activity) && $activity->exists;
    $lockedHistory = $isEdit && ($hasHistory ?? false);

    $selectedCategoryId = (string) old('activity_category_id', $isEdit ? $activity->activity_category_id : '');
    $selectedTargetOrg = (string) old('target_organization', $isEdit ? ($activity->target_organization?->value ?? 'GABUNGAN') : 'GABUNGAN');
    $selectedDate = old('activity_date', $isEdit ? $activity->activity_date?->format('Y-m-d') : now()->format('Y-m-d'));
    $selectedStartTime = old('start_time', $isEdit && $activity->start_time ? substr((string) $activity->start_time, 0, 5) : '');
    $selectedEndTime = old('end_time', $isEdit && $activity->end_time ? substr((string) $activity->end_time, 0, 5) : '');
@endphp

@if ($lockedHistory)
    <x-alert
        type="info"
        message="Kegiatan ini sudah memiliki riwayat presensi, sesi QR, atau transaksi poin. Kolom Kategori, Tanggal Kegiatan, dan Organisasi Sasaran dikunci agar konsistensi poin tetap terjaga."
        :dismissible="false" />
@endif

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <h3 class="h6 fw-bold mb-3 pb-2 border-bottom">Informasi Utama Kegiatan</h3>

        <x-form-input
            name="title"
            label="Nama Kegiatan"
            :value="$isEdit ? $activity->title : null"
            placeholder="Contoh: Rutinan Pembacaan Diba' & Kajian Kader"
            :required="true" />

        <div class="row g-3">
            <div class="col-12 col-sm-6">
                <div class="mb-3">
                    <label for="activity_category_id" class="form-label small fw-semibold">
                        Kategori Kegiatan <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <select id="activity_category_id"
                            name="activity_category_id"
                            class="form-select @error('activity_category_id') is-invalid @enderror"
                            @if ($lockedHistory) disabled @else required @endif>
                        <option value="">-- Pilih Kategori --</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected($selectedCategoryId === (string) $cat->id)>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('activity_category_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="col-12 col-sm-6">
                <div class="mb-3">
                    <label for="target_organization" class="form-label small fw-semibold">
                        Organisasi Sasaran <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <select id="target_organization"
                            name="target_organization"
                            class="form-select @error('target_organization') is-invalid @enderror"
                            @if ($lockedHistory) disabled @else required @endif>
                        @foreach (\App\Enums\TargetOrganization::cases() as $target)
                            <option value="{{ $target->value }}" @selected($selectedTargetOrg === $target->value)>
                                {{ $target->label() }}
                            </option>
                        @endforeach
                    </select>
                    @error('target_organization')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        <div class="mb-3">
            <label for="description" class="form-label small fw-semibold">Deskripsi Kegiatan (Opsional)</label>
            <textarea id="description"
                      name="description"
                      rows="5"
                      class="form-control @error('description') is-invalid @enderror"
                      placeholder="Tuliskan rincian agenda, materi, atau catatan untuk peserta...">{{ old('description', $isEdit ? $activity->description : null) }}</textarea>
            @error('description')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="poster" class="form-label small fw-semibold">Poster Kegiatan (Opsional)</label>

            @if ($isEdit && $activity->poster_path)
                <div class="p-3 rounded-3 border bg-light mb-2">
                    <div class="d-flex align-items-center gap-3">
                        <img src="{{ asset('storage/' . $activity->poster_path) }}"
                             alt="Poster {{ $activity->title }}"
                             class="rounded border object-fit-cover"
                             style="width: 72px; height: 72px;">
                        <div>
                            <div class="small fw-semibold text-dark mb-1">Poster saat ini tersedia</div>
                            <div class="form-check">
                                <input type="checkbox"
                                       class="form-check-input"
                                       id="remove_poster"
                                       name="remove_poster"
                                       value="1"
                                       @checked(old('remove_poster'))>
                                <label class="form-check-label small text-danger" for="remove_poster">
                                    Hapus poster saat ini
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <input type="file"
                   id="poster"
                   name="poster"
                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                   class="form-control @error('poster') is-invalid @enderror">
            @error('poster')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <div class="form-text small">
                Format JPG, PNG, atau WebP (maks. 3 MB, dimensi 100x100 s.d. 4000x4000 piksel).
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <h3 class="h6 fw-bold mb-3 pb-2 border-bottom">Jadwal, Lokasi &amp; Kapasitas</h3>

        <x-form-input
            name="activity_date"
            type="date"
            label="Tanggal Pelaksanaan"
            :value="$selectedDate"
            :disabled="$lockedHistory"
            :required="! $lockedHistory" />

        <div class="row g-3">
            <div class="col-12 col-sm-6">
                <x-form-input
                    name="start_time"
                    type="time"
                    label="Waktu Mulai (WIB)"
                    :value="$selectedStartTime"
                    :required="true" />
            </div>
            <div class="col-12 col-sm-6">
                <x-form-input
                    name="end_time"
                    type="time"
                    label="Waktu Selesai (WIB, Opsional)"
                    :value="$selectedEndTime"
                    helper="Kosongkan bila selesai melewati tengah malam." />
            </div>
        </div>

        <x-form-input
            name="location"
            label="Lokasi Kegiatan"
            :value="$isEdit ? $activity->location : null"
            placeholder="Contoh: Balai Desa Nglarangan / Masjid Jami'"
            :required="true" />

        <x-form-input
            name="organizer"
            label="Penyelenggara (Opsional)"
            :value="$isEdit ? $activity->organizer : null"
            placeholder="Contoh: PR IPNU & IPPNU Ranting Nglarangan" />

        <x-form-input
            name="quota"
            type="number"
            min="{{ $lockedHistory && ($seatsTaken ?? 0) > 0 ? $seatsTaken : 1 }}"
            max="10000"
            label="Kuota Peserta (Opsional)"
            :value="$isEdit ? $activity->quota : null"
            placeholder="Kosongkan jika tanpa batas kuota"
            :helper="$lockedHistory && ($seatsTaken ?? 0) > 0 ? 'Saat ini sudah ada ' . $seatsTaken . ' kursi terpakai (pending/disetujui).' : 'Isi angka 1 - 10.000 atau kosongkan bila tidak dibatasi.'" />
    </div>
</div>
