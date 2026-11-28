@props([
    'variant' => 'default', // 'default' | 'capsule' | 'compact'
    'href' => url('/'),
    'maxWidth' => '130px',
    'showText' => true,
])

@if ($variant === 'capsule')
    <a href="{{ $href }}" {{ $attributes->merge(['class' => 'pk-logo-capsule']) }}>
        <img src="{{ asset('images/logo/ranting-nglarangan.png') }}"
             alt="Logo IPNU dan IPPNU Ranting Nglarangan">
        @if ($showText)
            <span class="pk-logo-text">
                <span class="pk-logo-title">{{ config('app.name') }}</span>
                <span class="pk-logo-subtitle">Ranting Nglarangan, Kec. Kanor</span>
            </span>
        @endif
    </a>
@elseif ($variant === 'compact')
    <a href="{{ $href }}" {{ $attributes->merge(['class' => 'd-inline-flex align-items-center gap-2 text-decoration-none']) }}>
        <img src="{{ asset('images/logo/ranting-nglarangan.png') }}"
             alt="Logo IPNU dan IPPNU Ranting Nglarangan"
             style="height: 38px; width: auto;">
        @if ($showText)
            <div class="lh-sm">
                <div class="fw-bold" style="color: var(--pk-primary); font-size: 1rem;">{{ config('app.name') }}</div>
                <div class="text-muted" style="font-size: 0.72rem;">Ranting Nglarangan, Kec. Kanor</div>
            </div>
        @endif
    </a>
@else
    <a href="{{ $href }}" {{ $attributes->merge(['class' => 'd-inline-block text-decoration-none text-center']) }}>
        <img src="{{ asset('images/logo/ranting-nglarangan.png') }}"
             alt="Logo IPNU dan IPPNU Ranting Nglarangan"
             style="max-width: {{ $maxWidth }}; height: auto;">
    </a>
@endif
