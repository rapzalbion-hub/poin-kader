@props([
    'name',
    'id' => null,
    'label' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'helper' => null,
    'icon' => null,
    'required' => false,
])

@php
    $inputId = $id ?? $name;
    $resolvedValue = old($name, $value);
@endphp

<div class="mb-3">
    @if ($label)
        <label for="{{ $inputId }}" class="form-label small fw-semibold">
            {{ $label }}
            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    @if ($icon)
        <div class="input-group has-validation">
            <span class="input-group-text bg-light text-muted" aria-hidden="true">
                <i class="bi {{ $icon }}"></i>
            </span>
            <input type="{{ $type }}"
                   id="{{ $inputId }}"
                   name="{{ $name }}"
                   value="{{ $resolvedValue }}"
                   placeholder="{{ $placeholder }}"
                   @if ($required) required @endif
                   {{ $attributes->merge(['class' => 'form-control' . ($errors->has($name) ? ' is-invalid' : '')]) }}>
            @error($name)
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    @else
        <input type="{{ $type }}"
               id="{{ $inputId }}"
               name="{{ $name }}"
               value="{{ $resolvedValue }}"
               placeholder="{{ $placeholder }}"
               @if ($required) required @endif
               {{ $attributes->merge(['class' => 'form-control' . ($errors->has($name) ? ' is-invalid' : '')]) }}>
        @error($name)
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    @endif

    @if ($helper)
        <div class="form-text small">{{ $helper }}</div>
    @endif
</div>
