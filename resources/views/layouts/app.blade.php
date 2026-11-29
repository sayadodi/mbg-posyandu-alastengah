@if (request()->header('X-MBG-Partial') === '1')
<template id="mbg-partial-response"
          data-title="@yield('title', 'Dashboard')"
          data-url="{{ request()->fullUrl() }}"
          data-sidebar-counts='@json(auth()->user()?->canAccessPosyanduData() ? \App\Models\Penerima::categoryCountsFor(auth()->user()) : [])'>
    @if (auth()->user()?->isDeveloper() && app(\App\Services\MaintenanceModeService::class)->isEnabled())
        <div class="alert alert-danger d-flex flex-wrap align-items-center justify-content-between gap-3 py-3 px-5 mb-5 border border-danger border-dashed">
            <div class="d-flex align-items-center gap-2 fs-7 fw-semibold text-gray-900">
                <i class="bi bi-tools text-danger fs-4"></i>
                <span><strong>Mode Pemeliharaan (HTTP 503) Aktif</strong> — Warga &amp; kader melihat halaman pemeliharaan, sedangkan akun Developer tetap bisa mengakses aplikasi.</span>
            </div>
            <form method="POST" action="{{ route('dev.maintenance') }}" data-no-partial class="mb-0">
                @csrf
                <input type="hidden" name="enable" value="0">
                <button type="submit" class="btn btn-sm btn-danger fw-bold">
                    <i class="bi bi-power me-1"></i>Buka Layanan Kembali
                </button>
            </form>
        </div>
    @endif
    @if (auth()->user()?->hasDeveloperFullAccess())
        <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-3 py-3 px-5 mb-5 border border-warning border-dashed">
            <div class="d-flex align-items-center gap-2 fs-7 fw-semibold text-gray-900">
                <i class="bi bi-unlock-fill text-warning fs-4"></i>
                <span><strong>Mode Akses Penuh Developer Aktif</strong> — Seluruh izin data Posyandu sedang dibuka.</span>
            </div>
            <form method="POST" action="{{ route('dev.toggle-access') }}" data-no-partial class="mb-0">
                @csrf
                <input type="hidden" name="enable" value="0">
                <button type="submit" class="btn btn-sm btn-warning fw-bold">
                    <i class="bi bi-lock-fill me-1"></i>Tutup Akses Data
                </button>
            </form>
        </div>
    @endif
    @yield('content')
</template>
<div id="mbg-partial-scripts">
    @stack('scripts')
</div>
@else
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · Posyandu Desa Alastengah</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/brand/logo-mark.svg') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600,700&display=swap" rel="stylesheet">

    @include('partials.theme-mode')

    <link href="{{ asset('assets/plugins/global/plugins.bundle.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('assets/css/style.bundle.css') }}" rel="stylesheet" type="text/css">
    <link href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}" rel="stylesheet" type="text/css">
    @stack('styles')
</head>
<body id="kt_app_body"
      data-kt-app-layout="light-sidebar"
      data-kt-app-header-fixed="true"
      data-kt-app-sidebar-enabled="true"
      data-kt-app-sidebar-fixed="true"
      data-kt-app-sidebar-hoverable="true"
      data-kt-app-sidebar-push-header="true"
      data-kt-app-toolbar-enabled="false"
      class="app-default">

<div class="d-flex flex-column flex-root app-root" id="kt_app_root">
    <div class="app-page flex-column flex-column-fluid" id="kt_app_page">
        @include('partials.header')

        <div class="app-wrapper flex-column flex-row-fluid" id="kt_app_wrapper">
            @include('partials.sidebar')

            <div class="app-main flex-column flex-row-fluid" id="kt_app_main">
                <div class="d-flex flex-column flex-column-fluid">
                    <div id="kt_app_content" class="app-content flex-column-fluid">
                        <div id="kt_app_content_container" class="app-container container-fluid">
                            @if (auth()->user()?->isDeveloper() && app(\App\Services\MaintenanceModeService::class)->isEnabled())
        <div class="alert alert-danger d-flex flex-wrap align-items-center justify-content-between gap-3 py-3 px-5 mb-5 border border-danger border-dashed">
            <div class="d-flex align-items-center gap-2 fs-7 fw-semibold text-gray-900">
                <i class="bi bi-tools text-danger fs-4"></i>
                <span><strong>Mode Pemeliharaan (HTTP 503) Aktif</strong> — Warga &amp; kader melihat halaman pemeliharaan, sedangkan akun Developer tetap bisa mengakses aplikasi.</span>
            </div>
            <form method="POST" action="{{ route('dev.maintenance') }}" data-no-partial class="mb-0">
                @csrf
                <input type="hidden" name="enable" value="0">
                <button type="submit" class="btn btn-sm btn-danger fw-bold">
                    <i class="bi bi-power me-1"></i>Buka Layanan Kembali
                </button>
            </form>
        </div>
    @endif
    @if (auth()->user()?->hasDeveloperFullAccess())
                                <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-3 py-3 px-5 mb-5 border border-warning border-dashed">
                                    <div class="d-flex align-items-center gap-2 fs-7 fw-semibold text-gray-900">
                                        <i class="bi bi-unlock-fill text-warning fs-4"></i>
                                        <span><strong>Mode Akses Penuh Developer Aktif</strong> — Seluruh izin data Posyandu sedang dibuka.</span>
                                    </div>
                                    <form method="POST" action="{{ route('dev.toggle-access') }}" data-no-partial class="mb-0">
                                        @csrf
                                        <input type="hidden" name="enable" value="0">
                                        <button type="submit" class="btn btn-sm btn-warning fw-bold">
                                            <i class="bi bi-lock-fill me-1"></i>Tutup Akses Data
                                        </button>
                                    </form>
                                </div>
                            @endif
                            @yield('content')
                        </div>
                    </div>
                </div>

                @include('partials.footer')
            </div>
        </div>
    </div>
</div>

@include('partials.network-guard')
@include('partials.scripts')
<div id="mbg-page-scripts">
    @stack('scripts')
</div>
</body>
</html>
@endif
