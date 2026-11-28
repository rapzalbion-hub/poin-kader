@props([
    'name' => 'password',
    'id' => null,
    'label' => 'Kata Sandi',
    'placeholder' => 'Masukkan kata sandi',
    'helper' => null,
    'required' => false,
])

@php
    $inputId = $id ?? $name;
@endphp

<div class="mb-3">
    <div class="d-flex justify-content-between align-items-center">
        @if ($label)
            <label for="{{ $inputId }}" class="form-label small fw-semibold mb-1">
                {{ $label }}
                @if ($required)
                    <span class="text-danger" aria-hidden="true">*</span>
                @endif
            </label>
        @endif
        @if (isset($labelRight))
            {{ $labelRight }}
        @endif
    </div>

    <div class="input-group has-validation">
        <span class="input-group-text bg-light text-muted" aria-hidden="true">
            <i class="bi bi-lock"></i>
        </span>
        <input type="password"
               id="{{ $inputId }}"
               name="{{ $name }}"
               placeholder="{{ $placeholder }}"
               @if ($required) required @endif
               {{ $attributes->merge(['class' => 'form-control' . ($errors->has($name) ? ' is-invalid' : '')]) }}>
        <button type="button"
                class="btn btn-outline-secondary"
                data-password-toggle="{{ $inputId }}"
                aria-label="Tampilkan atau sembunyikan kata sandi"
                title="Tampilkan/Sembunyikan Kata Sandi">
            <i class="bi bi-eye" aria-hidden="true"></i>
        </button>
        @error($name)
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    @if ($helper)
        <div class="form-text small">{{ $helper }}</div>
    @endif
</div>
