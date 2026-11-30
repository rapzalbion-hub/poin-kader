@php
    use Illuminate\Support\Facades\Route;

    $currentUser = auth()->user();
    $roleValue = $currentUser?->role?->value ?? 'anggota';
    $roleLabel = $currentUser?->role?->label() ?? 'Pengguna';

    $rawSidebarMenu = config("menu.sidebar.{$roleValue}", []);
    $sidebarMenu = array_values(array_filter(
        $rawSidebarMenu,
        fn (array $item): bool => ! empty($item['route']) && Route::has($item['route'])
    ));

    $rawBottomNav = match ($roleValue) {
        'anggota' => config('menu.bottom_nav_anggota', []),
        'pengurus' => config('menu.bottom_nav_pengurus', []),
        default => [],
    };
    $bottomNav = array_values(array_filter(
        $rawBottomNav,
        fn (array $item): bool => ! empty($item['route']) && Route::has($item['route'])
    ));

    $profileRouteName = config("menu.profile_routes.{$roleValue}");
    $hasProfileRoute = is_string($profileRouteName) && Route::has($profileRouteName);

    $dashboardHref = \App\Services\AuthService::dashboardRouteForRole($currentUser?->role);
    $userInitial = mb_strtoupper(mb_substr((string) ($currentUser?->name ?? 'K'), 0, 1));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
    <div class="pk-app-wrapper">
        {{-- Sidebar Desktop --}}
        <aside class="pk-sidebar pk-sidebar-desktop d-none d-lg-flex" aria-label="Menu utama">
            <div class="pk-sidebar-brand">
                <x-logo variant="capsule" :href="$dashboardHref" />
            </div>

            <nav class="pk-sidebar-nav">
                <div class="pk-sidebar-section-label">Menu {{ $roleLabel }}</div>
                @foreach ($sidebarMenu as $item)
                    @php
                        $isActive = request()->routeIs($item['active'] ?? $item['route']);
                    @endphp
                    <a href="{{ route($item['route']) }}"
                       class="pk-nav-link {{ $isActive ? 'active' : '' }}"
                       @if ($isActive) aria-current="page" @endif>
                        <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="pk-sidebar-footer">
                <div class="fw-semibold text-white">IPNU &amp; IPPNU</div>
                <div>Ranting Nglarangan, Kec. Kanor</div>
            </div>
        </aside>

        {{-- Sidebar Mobile / Tablet (Offcanvas Drawer) --}}
        <div class="offcanvas offcanvas-start pk-sidebar-offcanvas d-lg-none"
             tabindex="-1"
             id="pkSidebarDrawer"
             aria-labelledby="pkSidebarDrawerLabel">
            <div class="pk-sidebar-brand d-flex align-items-center justify-content-between">
                <div id="pkSidebarDrawerLabel" class="flex-grow-1 me-2">
                    <x-logo variant="capsule" :href="$dashboardHref" />
                </div>
                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="offcanvas"
                        aria-label="Tutup menu"></button>
            </div>

            <nav class="pk-sidebar-nav">
                <div class="pk-sidebar-section-label">Menu {{ $roleLabel }}</div>
                @foreach ($sidebarMenu as $item)
                    @php
                        $isActive = request()->routeIs($item['active'] ?? $item['route']);
                    @endphp
                    <a href="{{ route($item['route']) }}"
                       class="pk-nav-link {{ $isActive ? 'active' : '' }}"
                       @if ($isActive) aria-current="page" @endif>
                        <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="pk-sidebar-footer">
                <div class="fw-semibold text-white">IPNU &amp; IPPNU</div>
                <div>Ranting Nglarangan, Kec. Kanor</div>
            </div>
        </div>

        {{-- Area Konten Utama --}}
        <div class="pk-main-area">
            {{-- Topbar --}}
            <header class="pk-topbar">
                <div class="d-flex align-items-center gap-2">
                    <button type="button"
                            class="btn btn-light d-lg-none"
                            data-bs-toggle="offcanvas"
                            data-bs-target="#pkSidebarDrawer"
                            aria-controls="pkSidebarDrawer"
                            aria-label="Buka menu navigasi">
                        <i class="bi bi-list fs-5" aria-hidden="true"></i>
                    </button>
                    <div>
                        <span class="fw-bold d-none d-sm-inline" style="color: var(--pk-heading);">
                            @yield('topbar_title', config('app.name'))
                        </span>
                        <span class="fw-bold d-sm-none" style="color: var(--pk-primary);">
                            {{ config('app.name') }}
                        </span>
                    </div>
                </div>

                {{-- Dropdown Pengguna --}}
                <div class="dropdown">
                    <button class="btn btn-light border-0 d-flex align-items-center gap-2 px-2 py-1"
                            type="button"
                            id="pkUserDropdownBtn"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">
                        <span class="pk-user-avatar" aria-hidden="true">{{ $userInitial }}</span>
                        <span class="text-start d-none d-md-block lh-sm">
                            <span class="d-block fw-semibold small text-dark">{{ $currentUser?->name }}</span>
                            <span class="d-block text-muted" style="font-size: 0.75rem;">{{ $roleLabel }}</span>
                        </span>
                        <i class="bi bi-chevron-down small text-muted" aria-hidden="true"></i>
                    </button>

                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border mt-1" aria-labelledby="pkUserDropdownBtn" style="min-width: 220px;">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-semibold small text-dark">{{ $currentUser?->name }}</div>
                            <div class="text-muted" style="font-size: 0.78rem;">&#64;{{ $currentUser?->username }} &bull; {{ $roleLabel }}</div>
                        </li>

                        @if ($hasProfileRoute)
                            <li>
                                <a class="dropdown-item d-flex align-items-center gap-2 py-2 small" href="{{ route($profileRouteName) }}">
                                    <i class="bi bi-person-circle text-muted" aria-hidden="true"></i>
                                    <span>Profil Saya</span>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                        @endif

                        <li>
                            <form method="POST" action="{{ route('logout') }}" class="m-0">
                                @csrf
                                <button type="submit"
                                        class="dropdown-item text-danger d-flex align-items-center gap-2 py-2 small"
                                        data-loading-text="Keluar...">
                                    <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                                    <span>Keluar</span>
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </header>

            {{-- Konten Halaman --}}
            <main class="pk-content {{ ! empty($bottomNav) ? 'pk-content-with-bottom-nav' : '' }}">
                <div class="container-fluid px-0" style="max-width: 1320px;">
                    <x-alert class="mb-3" />
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    {{-- Bottom Navigation Mobile Khusus Anggota & Pengurus --}}
    @if (! empty($bottomNav))
        <nav class="pk-bottom-nav d-lg-none" aria-label="Navigasi bawah">
            @foreach ($bottomNav as $navItem)
                @php
                    $isActive = request()->routeIs($navItem['active'] ?? $navItem['route']);
                    $isHighlight = ! empty($navItem['highlight']);
                @endphp
                <a href="{{ route($navItem['route']) }}"
                   class="pk-bottom-nav-item {{ $isActive ? 'active' : '' }} {{ $isHighlight ? 'pk-bottom-nav-highlight' : '' }}"
                   @if ($isActive) aria-current="page" @endif>
                    <i class="bi {{ $navItem['icon'] }}" aria-hidden="true"></i>
                    <span>{{ $navItem['label'] }}</span>
                </a>
            @endforeach
        </nav>
    @endif

    <x-confirm-modal />
    @stack('scripts')
</body>
</html>
