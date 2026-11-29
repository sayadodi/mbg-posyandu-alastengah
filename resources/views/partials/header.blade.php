@php
    $headerUser = auth()->user();
    $headerIsDeveloper = $headerUser?->isDeveloper() ?? false;
    $headerDevFullAccess = $headerUser?->hasDeveloperFullAccess() ?? false;
    $headerIsSuperAdmin = $headerUser?->isSuperAdmin() ?? false;
    $headerHomeUrl = $headerIsDeveloper && ! $headerDevFullAccess ? route('dev.monitor') : route('dashboard');
    $headerInitials = collect(explode(' ', $headerUser?->name ?? 'Admin Posyandu'))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<div id="kt_app_header"
     class="app-header"
     data-kt-sticky="true"
     data-kt-sticky-activate="{default: true, lg: true}"
     data-kt-sticky-name="app-header-minimize"
     data-kt-sticky-offset="{default: '200px', lg: '0'}"
     data-kt-sticky-animation="false">

    <div class="app-container container-fluid d-flex align-items-stretch justify-content-between" id="kt_app_header_container">

        <div class="d-flex align-items-center d-lg-none ms-n3 me-1" title="Tampilkan menu">
            <button type="button" class="btn btn-icon btn-active-color-primary w-35px h-35px" id="kt_app_sidebar_mobile_toggle">
                <i class="bi bi-list fs-1"></i>
            </button>
        </div>

        <div class="d-flex align-items-center flex-grow-1 flex-lg-grow-0">
            <a href="{{ $headerHomeUrl }}" class="d-flex d-lg-none align-items-center text-decoration-none">
                <img src="{{ asset('assets/brand/logo-mark.svg') }}"
                     alt="Logo Posyandu Desa Alastengah"
                     width="32"
                     height="32"
                     class="me-2 flex-shrink-0 rounded-2">
                <span class="fs-6 fw-bold text-gray-900">Posyandu Alastengah</span>
            </a>

            <div class="d-none d-lg-flex flex-column">
                <span class="fs-4 fw-bold text-gray-900" id="mbg-header-title">@yield('title', 'Dashboard')</span>
                <span class="fs-7 fw-semibold text-muted">Posyandu Desa Alastengah</span>
            </div>
        </div>

        <div class="d-flex align-items-stretch justify-content-between flex-lg-grow-1" id="kt_app_header_wrapper">
            <div class="app-navbar flex-shrink-0 ms-auto">

                <div class="app-navbar-item ms-1 ms-md-3">
                    <button type="button"
                            id="mbg-theme-toggle"
                            class="btn btn-icon btn-color-gray-700 btn-active-color-primary w-35px h-35px"
                            data-bs-toggle="tooltip"
                            data-bs-trigger="hover"
                            title="Ganti tema terang/gelap">
                        <i class="bi bi-sun-fill fs-2 theme-light-show"></i>
                        <i class="bi bi-moon-stars-fill fs-2 theme-dark-show"></i>
                    </button>
                </div>

                <div class="app-navbar-item ms-1 ms-md-3" id="kt_header_user_menu_toggle">
                    <div class="cursor-pointer symbol symbol-35px"
                         data-kt-menu-trigger="{default: 'click', lg: 'hover'}"
                         data-kt-menu-attach="parent"
                         data-kt-menu-placement="bottom-end">
                        <span class="symbol-label bg-light-primary text-primary fw-bold">{{ $headerInitials ?: 'A' }}</span>
                    </div>

                    <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-800 menu-state-bg menu-state-color fw-semibold py-4 fs-6 w-275px" data-kt-menu="true">
                        <div class="menu-item px-3">
                            <div class="menu-content d-flex align-items-center px-3">
                                <div class="symbol symbol-50px me-4">
                                    <span class="symbol-label bg-light-primary text-primary fw-bold fs-3">{{ $headerInitials ?: 'A' }}</span>
                                </div>
                                <div class="d-flex flex-column min-w-0">
                                    <div class="fw-bold fs-5 text-truncate">{{ $headerUser?->name ?? 'Admin Posyandu' }}</div>
                                    <span class="fw-semibold text-muted fs-7 text-truncate">{{ $headerUser?->email }}</span>
                                    <span class="fw-semibold text-primary fs-8 text-truncate">
                                        @if ($headerIsDeveloper)
                                            {{ $headerDevFullAccess ? 'Developer · Mode Akses Penuh' : 'Developer · Pantau Sistem' }}
                                        @else
                                            {{ $headerIsSuperAdmin ? 'Super Admin' : 'Petugas • ' . ($headerUser?->dusun?->nama ?? '-') }}
                                        @endif
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="separator my-2"></div>

                        @if ($headerIsDeveloper)
                            <div class="menu-item px-5">
                                <a href="{{ route('dev.monitor') }}" class="menu-link px-5">
                                    <span class="menu-icon"><i class="bi bi-cpu fs-3"></i></span>
                                    <span class="menu-title">Pantau Sistem (Dev)</span>
                                </a>
                            </div>
                        @endif

                        @if ($headerIsSuperAdmin)
                            <div class="menu-item px-5">
                                <a href="{{ url('/pengaturan') }}" class="menu-link px-5">
                                    <span class="menu-icon"><i class="bi bi-gear fs-3"></i></span>
                                    <span class="menu-title">Pengaturan &amp; Akun</span>
                                </a>
                            </div>
                        @endif

                        <div class="menu-item px-5">
                            <form method="POST" action="{{ url('/logout') }}">
                                @csrf
                                <button type="submit" class="menu-link px-5 w-100 border-0 bg-transparent text-start">
                                    <span class="menu-icon"><i class="bi bi-box-arrow-right fs-3"></i></span>
                                    <span class="menu-title">Keluar</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
