@props([
    'icon' => 'bi-bar-chart-fill',
    'label',
    'value',
    'description' => null,
    'color' => 'primary', // 'primary' | 'success' | 'warning' | 'info' | 'danger'
])

@php
    $iconClass = match ($color) {
        'success' => 'pk-stat-icon-success',
        'warning' => 'pk-stat-icon-warning',
        'info' => 'pk-stat-icon-info',
        'danger' => 'pk-stat-icon-danger',
        default => 'pk-stat-icon-primary',
    };
@endphp

<div {{ $attributes->merge(['class' => 'pk-stat-card']) }}>
    <div class="pk-stat-icon {{ $iconClass }}" aria-hidden="true">
        <i class="bi {{ $icon }}"></i>
    </div>
    <div class="flex-grow-1 min-w-0">
        <div class="pk-stat-label">{{ $label }}</div>
        <div class="pk-stat-value">{{ $value }}</div>
        @if ($description)
            <div class="pk-stat-desc">{{ $description }}</div>
        @endif
    </div>
</div>
