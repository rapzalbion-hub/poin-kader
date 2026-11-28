@props([
    'type' => null, // 'success' | 'danger' | 'warning' | 'info'
    'message' => null,
    'dismissible' => true,
])

@php
    $alerts = [];

    if ($message !== null) {
        $resolvedType = $type ?? 'info';
        if ($resolvedType === 'error') {
            $resolvedType = 'danger';
        }
        $alerts[] = [
            'type' => $resolvedType,
            'message' => $message,
            'autoDismiss' => $resolvedType === 'success',
        ];
    } else {
        if (session('success')) {
            $alerts[] = ['type' => 'success', 'message' => session('success'), 'autoDismiss' => true];
        }
        if (session('status')) {
            $alerts[] = ['type' => 'success', 'message' => session('status'), 'autoDismiss' => true];
        }
        if (session('error')) {
            $alerts[] = ['type' => 'danger', 'message' => session('error'), 'autoDismiss' => false];
        }
        if (session('warning')) {
            $alerts[] = ['type' => 'warning', 'message' => session('warning'), 'autoDismiss' => false];
        }
        if (session('info')) {
            $alerts[] = ['type' => 'info', 'message' => session('info'), 'autoDismiss' => false];
        }
    }
@endphp

@foreach ($alerts as $item)
    @php
        $icon = match ($item['type']) {
            'success' => 'bi-check-circle-fill',
            'danger' => 'bi-exclamation-triangle-fill',
            'warning' => 'bi-exclamation-circle-fill',
            default => 'bi-info-circle-fill',
        };
    @endphp
    <div {{ $attributes->merge(['class' => 'alert alert-' . $item['type'] . ($dismissible ? ' alert-dismissible fade show' : '') . ' small py-2 px-3']) }}
         role="alert"
         @if ($item['autoDismiss']) data-auto-dismiss="true" @endif>
        <div class="d-flex align-items-center gap-2">
            <i class="bi {{ $icon }} flex-shrink-0" aria-hidden="true"></i>
            <div>{{ $item['message'] }}</div>
        </div>
        @if ($dismissible)
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup peringatan"></button>
        @endif
    </div>
@endforeach
