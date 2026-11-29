@php
    $currentUser = auth()->user();
    $isDeveloper = $currentUser?->isDeveloper() ?? false;
    $canAccessPosyandu = $currentUser?->canAccessPosyanduData() ?? false;
    $isSuperAdmin = $currentUser?->isSuperAdmin() ?? false;
    $sidebarCounts = $canAccessPosyandu ? \App\Models\Penerima::categoryCountsFor($currentUser) : [];
    $brandHomeUrl = $isDeveloper && ! $canAccessPosyandu ? route('dev.monitor') : route('dashboard');

    $categories = $canAccessPosyandu ? [
        ['step' => 1, 'kode' => 'bumil', 'label' => 'Ibu Hamil', 'url' => url('/penerima/bumil'), 'icon' => 'bi-person-circle', 'count' => $sidebarCounts['bumil'] ?? 0, 'active' => request()->is('penerima/bumil')],
        ['step' => 2, 'kode' => 'busui', 'label' => 'Ibu Menyusui', 'url' => url('/penerima/busui'), 'icon' => 'bi-person-badge', 'count' => $sidebarCounts['busui'] ?? 0, 'active' => request()->is('penerima/busui')],
        ['step' => 3, 'kode' => 'batita', 'label' => 'Batita', 'url' => url('/penerima/batita'), 'icon' => 'bi-person', 'count' => $sidebarCounts['batita'] ?? 0, 'active' => request()->is('penerima/batita')],
        ['step' => 4, 'kode' => 'balita', 'label' => 'Balita', 'url' => url('/penerima/balita'), 'icon' => 'bi-people', 'count' => $sidebarCounts['balita'] ?? 0, 'active' => request()->is('penerima/balita')],
    ] : [];

    $settings = $canAccessPosyandu ? array_values(array_filter([
        ['label' => 'Master Ibu', 'url' => url('/master-ibu'), 'icon' => 'bi-person-vcard', 'active' => request()->is('master-ibu*')],
        $isSuperAdmin ? ['label' => 'Dusun', 'url' => url('/dusun'), 'icon' => 'bi-house-door', 'active' => request()->is('dusun*')] : null,
        $isSuperAdmin ? ['label' => 'Kolom Dinamis', 'url' => url('/kolom'), 'icon' => 'bi-sliders', 'active' => request()->is('kolom*')] : null,
        ['label' => 'Export Laporan', 'url' => url('/export'), 'icon' => 'bi-file-earmark-arrow-down', 'active' => request()->is('export*')],
        $isSuperAdmin ? ['label' => 'Pengaturan & Akun', 'url' => url('/pengaturan'), 'icon' => 'bi-gear', 'active' => request()->is('pengaturan*')] : null,
    ])) : [];
@endphp

<div id="kt_app_sidebar" class="app-sidebar flex-column"
     data-kt-drawer="true"
     data-kt-drawer-name="app-sidebar"
     data-kt-drawer-activate="{default: true, lg: false}"
     data-kt-drawer-overlay="true"
     data-kt-drawer-width="240px"
     data-kt-drawer-direction="start"
     data-kt-drawer-toggle="#kt_app_sidebar_mobile_toggle">

    <div class="app-sidebar-logo px-6" id="kt_app_sidebar_logo">
        <a href="{{ $brandHomeUrl }}" class="d-flex align-items-center text-decoration-none min-w-0">
            <img src="{{ asset('assets/brand/logo-mark.svg') }}"
                 alt="Logo Posyandu Desa Alastengah"
                 width="36"
                 height="36"
                 class="me-3 flex-shrink-0 rounded-2">
            <span class="app-sidebar-logo-default d-flex flex-column lh-sm min-w-0">
                <span class="fs-6 fw-bold text-gray-900 text-truncate">Posyandu Alastengah</span>
                <span class="fs-9 fw-semibold text-muted text-truncate">Desa Alastengah · MBG</span>
            </span>
        </a>

        <div id="kt_app_sidebar_toggle"
             class="app-sidebar-toggle btn btn-icon btn-shadow btn-sm btn-color-muted btn-active-color-primary h-30px w-30px position-absolute top-50 start-100 translate-middle"
             data-kt-toggle="true"
             data-kt-toggle-state="active"
             data-kt-toggle-target="body"
             data-kt-toggle-name="app-sidebar-minimize"
             data-bs-toggle="tooltip"
             data-bs-trigger="hover"
             title="Ciutkan sidebar">
            <i class="bi bi-chevron-left fs-5"></i>
        </div>
    </div>

    <div class="app-sidebar-menu overflow-hidden flex-column-fluid">
        <div id="kt_app_sidebar_menu_wrapper" class="app-sidebar-wrapper">
            <div id="kt_app_sidebar_menu_scroll"
                 class="scroll-y my-5 mx-3"
                 data-kt-scroll="true"
                 data-kt-scroll-activate="true"
                 data-kt-scroll-height="auto"
                 data-kt-scroll-dependencies="#kt_app_sidebar_logo"
                 data-kt-scroll-wrappers="#kt_app_sidebar_menu"
                 data-kt-scroll-offset="5px"
                 data-kt-scroll-save-state="true">

                <div class="menu menu-column menu-rounded menu-sub-indention fw-semibold fs-6"
                     id="kt_app_sidebar_menu"
                     data-kt-menu="true"
                     data-kt-menu-expand="false">

                    @if ($isDeveloper)
                        <div class="menu-item pt-2">
                            <div class="menu-content">
                                <span class="menu-heading fw-bold text-uppercase fs-7 text-muted">Developer</span>
                            </div>
                        </div>

                        <div class="menu-item">
                            <a class="menu-link {{ request()->routeIs('dev.*') ? 'active' : '' }}" href="{{ route('dev.monitor') }}">
                                <span class="menu-icon"><i class="bi bi-cpu fs-3"></i></span>
                                <span class="menu-title">Pantau Sistem</span>
                            </a>
                        </div>
                    @endif

                    @if ($canAccessPosyandu)
                        <div class="menu-item {{ $isDeveloper ? 'pt-5' : 'pt-2' }}">
                            <div class="menu-content">
                                <span class="menu-heading fw-bold text-uppercase fs-7 text-muted">Ringkasan</span>
                            </div>
                        </div>

                        <div class="menu-item">
                            <a class="menu-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                                <span class="menu-icon"><i class="bi bi-grid-1x2 fs-3"></i></span>
                                <span class="menu-title">Dashboard</span>
                            </a>
                        </div>

                        <div class="menu-item pt-5">
                            <div class="menu-content">
                                <span class="menu-heading fw-bold text-uppercase fs-7 text-muted">Data Penerima</span>
                            </div>
                        </div>

                        <div class="mbg-sidebar-timeline">
                            @foreach ($categories as $item)
                                <div class="menu-item">
                                    <a class="menu-link {{ $item['active'] ? 'active' : '' }}" href="{{ $item['url'] }}">
                                        <span class="mbg-timeline-step" aria-hidden="true">{{ $item['step'] }}</span>
                                        <span class="menu-icon"><i class="bi {{ $item['icon'] }} fs-3"></i></span>
                                        <span class="menu-title">{{ $item['label'] }}</span>
                                        <span class="mbg-timeline-count" data-sidebar-count="{{ $item['kode'] }}">{{ number_format($item['count']) }}</span>
                                    </a>
                                </div>
                            @endforeach
                        </div>

                        <div class="menu-item pt-5">
                            <div class="menu-content">
                                <span class="menu-heading fw-bold text-uppercase fs-7 text-muted">Pengelolaan</span>
                            </div>
                        </div>

                        @foreach ($settings as $item)
                            <div class="menu-item">
                                <a class="menu-link {{ $item['active'] ? 'active' : '' }}" href="{{ $item['url'] }}">
                                    <span class="menu-icon"><i class="bi {{ $item['icon'] }} fs-3"></i></span>
                                    <span class="menu-title">{{ $item['label'] }}</span>
                                </a>
                            </div>
                        @endforeach
                    @endif

                    <div class="menu-item pt-3">
                        <a class="menu-link" href="{{ route('portal.index') }}" target="_blank" data-no-partial>
                            <span class="menu-icon"><i class="bi bi-box-arrow-up-right fs-4"></i></span>
                            <span class="menu-title">Portal Publik Warga</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
