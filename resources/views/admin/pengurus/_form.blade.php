@php
    $isEdit = isset($pengurus) && $pengurus->exists;
    $member = $isEdit ? $pengurus->member : null;

    $selectedOrg = old('organization', $member?->organization?->value ?? '');
    $selectedGender = old('gender', $member?->gender?->value ?? '');
    $selectedJoinDate = old('join_date', $member?->join_date?->format('Y-m-d') ?? now()->format('Y-m-d'));
    $selectedActive = (string) old('is_active', $isEdit ? ($pengurus->is_active ? '1' : '0') : '1');
@endphp

<div class="row g-4" data-org-gender-watch>
    <div class="col-12 col-lg-6">
        <h3 class="h6 fw-bold mb-3 pb-2 border-bottom">Data Akun Pengurus</h3>

        <x-form-input
            name="name"
            label="Nama Lengkap"
            :value="$isEdit ? $pengurus->name : null"
            placeholder="Contoh: Ahmad Fauzi"
            :required="true" />

        <x-form-input
            name="username"
            label="Username"
            :value="$isEdit ? $pengurus->username : null"
            placeholder="Contoh: ahmad.fauzi"
            helper="3-50 karakter: huruf kecil, angka, titik (.), garis bawah (_), atau strip (-)."
            :required="true" />

        <div class="row g-3">
            <div class="col-12 col-sm-6">
                <x-form-input
                    name="email"
                    type="email"
                    label="Alamat Email (Opsional)"
                    :value="$isEdit ? $pengurus->email : null"
                    placeholder="nama@contoh.id" />
            </div>
            <div class="col-12 col-sm-6">
                <x-form-input
                    name="phone"
                    label="Nomor HP (Opsional)"
                    :value="$isEdit ? $pengurus->phone : null"
                    placeholder="081234567890" />
            </div>
        </div>

        <div class="mb-3">
            <label for="is_active" class="form-label small fw-semibold">
                Status Akun <span class="text-danger" aria-hidden="true">*</span>
            </label>
            <select id="is_active" name="is_active" class="form-select @error('is_active') is-invalid @enderror" required>
                <option value="1" @selected($selectedActive === '1')>Aktif (Dapat masuk ke sistem)</option>
                <option value="0" @selected($selectedActive === '0')>Nonaktif (Tidak dapat masuk)</option>
            </select>
            @error('is_active')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        @if (! $isEdit)
            <div class="p-3 rounded-3 border bg-light mt-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-bold text-dark">Kata Sandi Awal</span>
                    <button type="button"
                            class="btn btn-outline-primary btn-sm"
                            data-generate-password="password"
                            data-generate-password-confirm="password_confirmation">
                        <i class="bi bi-magic" aria-hidden="true"></i>
                        <span>Buat Acak</span>
                    </button>
                </div>

                <x-password-input
                    name="password"
                    id="password"
                    label="Kata Sandi"
                    placeholder="Minimal 8 karakter (huruf & angka)"
                    autocomplete="new-password"
                    :required="true" />

                <x-password-input
                    name="password_confirmation"
                    id="password_confirmation"
                    label="Konfirmasi Kata Sandi"
                    placeholder="Ulangi kata sandi"
                    autocomplete="new-password"
                    :required="true" />
            </div>
        @endif
    </div>

    <div class="col-12 col-lg-6">
        <h3 class="h6 fw-bold mb-3 pb-2 border-bottom">Profil Kepengurusan</h3>

        @if ($isEdit && $member === null)
            <x-alert
                type="info"
                message="Akun pengurus ini belum memiliki baris profil keanggotaan. Silakan lengkapi jabatan, organisasi, jenis kelamin, dan tanggal bergabung di bawah ini."
                :dismissible="false" />
        @endif

        <x-form-input
            name="position"
            label="Jabatan Kepengurusan"
            :value="$member?->position"
            placeholder="Contoh: Ketua IPNU / Sekretaris IPPNU / Wakil Ketua"
            :required="true" />

        <div class="row g-3">
            <div class="col-12 col-sm-6">
                <div class="mb-3">
                    <label for="organization" class="form-label small fw-semibold">
                        Organisasi <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <select id="organization"
                            name="organization"
                            class="form-select @error('organization') is-invalid @enderror"
                            data-org-select
                            required>
                        <option value="">-- Pilih Organisasi --</option>
                        @foreach (\App\Enums\Organization::cases() as $org)
                            <option value="{{ $org->value }}" @selected($selectedOrg === $org->value)>
                                {{ $org->label() }}
                            </option>
                        @endforeach
                    </select>
                    @error('organization')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="col-12 col-sm-6">
                <div class="mb-3">
                    <label for="gender" class="form-label small fw-semibold">
                        Jenis Kelamin <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <select id="gender"
                            name="gender"
                            class="form-select @error('gender') is-invalid @enderror"
                            data-gender-select
                            required>
                        <option value="">-- Pilih Jenis Kelamin --</option>
                        @foreach (\App\Enums\Gender::cases() as $g)
                            <option value="{{ $g->value }}" @selected($selectedGender === $g->value)>
                                {{ $g->label() }} ({{ $g->value }})
                            </option>
                        @endforeach
                    </select>
                    @error('gender')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        {{-- Peringatan non-blokir jika kombinasi gender & organisasi tidak lazim --}}
        <div class="alert alert-warning small py-2 px-3 d-none" data-org-gender-warning role="status">
            <i class="bi bi-exclamation-circle-fill me-1" aria-hidden="true"></i>
            <span data-org-gender-warning-text>
                Perhatian: Kombinasi jenis kelamin dan organisasi (IPNU/IPPNU) tampak tidak sesuai kebiasaan. Pastikan pilihan sudah benar sebelum menyimpan.
            </span>
        </div>

        <x-form-input
            name="join_date"
            type="date"
            label="Tanggal Bergabung"
            :value="$selectedJoinDate"
            max="{{ now()->format('Y-m-d') }}"
            :required="true" />

        <div class="mb-3">
            <label for="address" class="form-label small fw-semibold">Alamat Lengkap (Opsional)</label>
            <textarea id="address"
                      name="address"
                      rows="3"
                      class="form-control @error('address') is-invalid @enderror"
                      placeholder="Dusun/RT/RW, Desa Nglarangan, Kec. Kanor">{{ old('address', $member?->address) }}</textarea>
            @error('address')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>
