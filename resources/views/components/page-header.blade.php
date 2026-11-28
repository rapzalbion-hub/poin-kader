@props([
    'title',
    'subtitle' => null,
    'breadcrumbs' => [], // [['label' => '...', 'url' => '...'], ...]
])

<div {{ $attributes->merge(['class' => 'd-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4']) }}>
    <div>
        @if (! empty($breadcrumbs))
            <nav aria-label="breadcrumb" class="mb-1">
                <ol class="breadcrumb small mb-0">
                    @foreach ($breadcrumbs as $crumb)
                        @if (! $loop->last && ! empty($crumb['url']))
                            <li class="breadcrumb-item">
                                <a href="{{ $crumb['url'] }}" class="text-decoration-none text-muted">{{ $crumb['label'] }}</a>
                            </li>
                        @else
                            <li class="breadcrumb-item active" aria-current="page">{{ $crumb['label'] }}</li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif

        <h1 class="h4 fw-bold mb-0">{{ $title }}</h1>

        @if ($subtitle)
            <p class="text-muted small mb-0 mt-1">{{ $subtitle }}</p>
        @endif
    </div>

    @if (isset($actions) && $actions->isNotEmpty())
        <div class="d-flex flex-wrap align-items-center gap-2">
            {{ $actions }}
        </div>
    @elseif ($slot->isNotEmpty())
        <div class="d-flex flex-wrap align-items-center gap-2">
            {{ $slot }}
        </div>
    @endif
</div>
