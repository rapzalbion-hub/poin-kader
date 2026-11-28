@props([
    'icon' => 'bi-inbox',
    'title' => 'Belum Ada Data',
    'message' => 'Data akan ditampilkan di sini setelah tersedia.',
])

<div {{ $attributes->merge(['class' => 'pk-empty-state']) }}>
    <div class="pk-empty-icon" aria-hidden="true">
        <i class="bi {{ $icon }}"></i>
    </div>
    <div class="pk-empty-title">{{ $title }}</div>
    <p class="pk-empty-text">{{ $message }}</p>

    @if ($slot->isNotEmpty())
        <div class="mt-3">
            {{ $slot }}
        </div>
    @endif
</div>
