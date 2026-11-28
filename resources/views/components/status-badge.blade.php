@props([
    'status', // BackedEnum instance atau string
    'color' => null,
    'icon' => null,
])

@php
    $resolvedLabel = '';
    $resolvedColor = $color ?? 'secondary';

    if (is_object($status)) {
        if (method_exists($status, 'label')) {
            $resolvedLabel = $status->label();
        } elseif ($status instanceof \BackedEnum) {
            $resolvedLabel = (string) $status->value;
        } elseif ($status instanceof \UnitEnum) {
            $resolvedLabel = $status->name;
        }

        if ($color === null && method_exists($status, 'color')) {
            $resolvedColor = $status->color();
        } elseif ($color === null) {
            $resolvedColor = 'primary';
        }
    } else {
        $resolvedLabel = (string) $status;
    }

    $badgeClass = match ($resolvedColor) {
        'primary' => 'pk-badge-primary',
        'success' => 'pk-badge-success',
        'warning' => 'pk-badge-warning',
        'danger' => 'pk-badge-danger',
        'info' => 'pk-badge-info',
        default => 'pk-badge-secondary',
    };
@endphp

<span {{ $attributes->merge(['class' => "pk-badge {$badgeClass}"]) }}>
    @if ($icon)
        <i class="bi {{ $icon }}" aria-hidden="true"></i>
    @endif
    <span>{{ $resolvedLabel }}</span>
</span>
