@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
    'bodyClass' => 'p-4',
])

<div {{ $attributes->merge(['class' => 'card pk-card']) }}>
    @if ($title || isset($headerActions))
        <div class="pk-card-header">
            <div>
                @if ($title)
                    <h2 class="h6 fw-bold mb-0 d-flex align-items-center gap-2">
                        @if ($icon)
                            <i class="bi {{ $icon }}" style="color: var(--pk-primary);" aria-hidden="true"></i>
                        @endif
                        <span>{{ $title }}</span>
                    </h2>
                @endif
                @if ($subtitle)
                    <p class="text-muted small mb-0 mt-1">{{ $subtitle }}</p>
                @endif
            </div>
            @if (isset($headerActions))
                <div class="d-flex align-items-center gap-2">
                    {{ $headerActions }}
                </div>
            @endif
        </div>
    @endif

    <div class="card-body {{ $bodyClass }}">
        {{ $slot }}
    </div>

    @if (isset($footer))
        <div class="card-footer bg-transparent border-top px-4 py-3">
            {{ $footer }}
        </div>
    @endif
</div>
