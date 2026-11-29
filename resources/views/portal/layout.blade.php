@if (request()->header('X-MBG-Partial') === '1')
<template id="mbg-portal-partial" data-title="@yield('title', 'Posyandu Desa Alastengah — Layanan Informasi Program MBG')" data-url="{{ request()->fullUrl() }}">
    @yield('content')
</template>
<div id="mbg-portal-scripts">
    @stack('scripts')
</div>
@else
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Posyandu Desa Alastengah — Layanan Informasi Program MBG')</title>
    <meta name="description" content="@yield('description', 'Layanan informasi dan verifikasi mandiri status penerima program Makan Bergizi Gratis (MBG) Posyandu Desa Alastengah menggunakan 16 digit NIK.')">

    {{-- Favicon & Apple Touch Icon --}}
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/brand/logo-mark.svg') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

    {{-- Open Graph (WhatsApp & Sosial Media) --}}
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="@yield('og_title', 'Posyandu Desa Alastengah — Layanan Informasi Program MBG')">
    <meta property="og:description" content="@yield('og_description', 'Layanan resmi verifikasi status kepesertaan Ibu Hamil, Ibu Menyusui, Batita, dan Balita pada program Makan Bergizi Gratis (MBG) Posyandu Desa Alastengah.')">
    <meta property="og:image" content="{{ asset('assets/brand/og-image.webp') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">

    {{-- Google Fonts: Playfair Display + Plus Jakarta Sans --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="{{ asset('css/portal.css') }}?v={{ filemtime(public_path('css/portal.css')) }}" rel="stylesheet">
</head>
<body>
    <div id="portal-progress" aria-hidden="true"></div>

    <header class="portal-header">
        <div class="portal-container portal-header-inner">
            <a href="{{ route('portal.index') }}" class="portal-brand">
                <img src="{{ asset('assets/brand/logo-mark.svg') }}"
                     alt="Logo Posyandu Desa Alastengah"
                     width="36"
                     height="36"
                     class="portal-logo-mark">
                <span class="portal-brand-text">
                    <span class="portal-brand-title">Posyandu Desa Alastengah</span>
                    <span class="portal-brand-sub">Layanan Informasi Program MBG</span>
                </span>
            </a>

            <nav class="portal-nav-desktop" aria-label="Navigasi Portal">
                <a href="{{ route('portal.index') }}" class="portal-nav-link {{ request()->routeIs('portal.index') ? 'is-active' : '' }}">Beranda</a>
                <a href="{{ route('portal.cakupan') }}" class="portal-nav-link {{ request()->routeIs('portal.cakupan') ? 'is-active' : '' }}">Data Cakupan</a>
                <a href="{{ route('portal.panduan') }}" class="portal-nav-link {{ request()->routeIs('portal.panduan') ? 'is-active' : '' }}">Panduan</a>
                @auth
                    @php
                        $portalDashUrl = (auth()->user()->isDeveloper() && ! auth()->user()->hasDeveloperFullAccess())
                            ? route('dev.monitor')
                            : route('dashboard');
                        $portalDashLabel = (auth()->user()->isDeveloper() && ! auth()->user()->hasDeveloperFullAccess())
                            ? 'Panel Developer'
                            : 'Dashboard Petugas';
                    @endphp
                    <a href="{{ $portalDashUrl }}" data-no-partial class="portal-btn-outline">
                        {{ $portalDashLabel }}
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </a>
                @else
                    <a href="{{ route('login') }}" data-no-partial class="portal-btn-outline">
                        Masuk Petugas
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </a>
                @endauth
            </nav>

            <button type="button"
                    id="portal-menu-btn"
                    class="portal-menu-toggle"
                    aria-expanded="false"
                    aria-controls="portal-mobile-drawer"
                    aria-label="Buka menu navigasi">
                <svg id="portal-menu-icon-open" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
                <svg id="portal-menu-icon-close" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
        </div>

        <div id="portal-mobile-drawer" class="portal-mobile-drawer">
            <nav class="portal-mobile-nav" aria-label="Navigasi Mobile">
                <a href="{{ route('portal.index') }}" class="{{ request()->routeIs('portal.index') ? 'is-active' : '' }}">Beranda</a>
                <a href="{{ route('portal.cakupan') }}" class="{{ request()->routeIs('portal.cakupan') ? 'is-active' : '' }}">Data Cakupan</a>
                <a href="{{ route('portal.panduan') }}" class="{{ request()->routeIs('portal.panduan') ? 'is-active' : '' }}">Panduan</a>
                @auth
                    <a href="{{ $portalDashUrl }}" data-no-partial class="portal-btn-outline">{{ $portalDashLabel }} &rarr;</a>
                @else
                    <a href="{{ route('login') }}" data-no-partial class="portal-btn-outline">Masuk Petugas &rarr;</a>
                @endauth
            </nav>
        </div>
    </header>

    <main id="portal-main">
        @yield('content')
    </main>

    <footer class="portal-footer">
        <div class="portal-container portal-footer-inner">
            <div class="footer-brand">
                <img src="{{ asset('assets/brand/logo-emblem.png') }}"
                     alt="Emblem Posyandu Desa Alastengah"
                     width="44"
                     height="44"
                     loading="lazy"
                     class="footer-emblem">
                <div>
                    <div class="footer-title">Posyandu Desa Alastengah &middot; Program Makan Bergizi Gratis (MBG)</div>
                    <div class="footer-note">Layanan resmi informasi dan verifikasi status kepesertaan warga. Data sensitif kependudukan &amp; kesehatan tidak pernah dipublikasikan.</div>
                </div>
            </div>
            <div>
                @auth
                    <a href="{{ $portalDashUrl }}" data-no-partial class="portal-btn-outline">{{ $portalDashLabel }} &rarr;</a>
                @else
                    <a href="{{ route('login') }}" data-no-partial class="portal-btn-outline">Masuk Petugas &rarr;</a>
                @endauth
            </div>
        </div>
    </footer>

    <script>
        (function () {
            var btn = document.getElementById('portal-menu-btn');
            var drawer = document.getElementById('portal-mobile-drawer');
            var iconOpen = document.getElementById('portal-menu-icon-open');
            var iconClose = document.getElementById('portal-menu-icon-close');

            function setDrawer(open) {
                if (!drawer || !btn) return;
                drawer.classList.toggle('is-open', open);
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (iconOpen) iconOpen.style.display = open ? 'none' : '';
                if (iconClose) iconClose.style.display = open ? '' : 'none';
            }

            if (btn && drawer) {
                btn.addEventListener('click', function () {
                    setDrawer(!drawer.classList.contains('is-open'));
                });
            }

            /* ---------- Portal Partial Navigation (PJAX) + Prefetch Instan ---------- */
            var mainEl = document.getElementById('portal-main');
            var scriptsHost = document.getElementById('portal-page-scripts');
            var progress = document.getElementById('portal-progress');
            if (!mainEl || !window.fetch || !window.history || !window.history.pushState) return;

            var portalPaths = ['/', '/cakupan', '/panduan'];
            var cache = new Map();
            var CACHE_TTL = 30000;
            var activeCtrl = null;

            function normalizePath(urlStr) {
                try {
                    return new URL(urlStr, window.location.origin).pathname.replace(/\/+$/, '') || '/';
                } catch (e) {
                    return '';
                }
            }

            function isPortalLink(link, event) {
                if (!link || !link.href) return false;
                if (event && (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey)) {
                    return false;
                }
                if (link.hasAttribute('data-no-partial') || link.hasAttribute('download')) return false;
                if (link.target && link.target !== '_self') return false;
                var raw = link.getAttribute('href') || '';
                if (!raw || raw.charAt(0) === '#' || raw.indexOf('javascript:') === 0) return false;
                try {
                    var u = new URL(link.href, window.location.origin);
                    if (u.origin !== window.location.origin) return false;
                    return portalPaths.indexOf(normalizePath(link.href)) !== -1;
                } catch (e) {
                    return false;
                }
            }

            function setLoading(on) {
                if (on) {
                    mainEl.classList.add('is-loading');
                    if (progress) {
                        progress.style.width = '72%';
                        progress.classList.add('is-active');
                    }
                } else {
                    mainEl.classList.remove('is-loading');
                    if (progress) {
                        progress.style.width = '100%';
                        setTimeout(function () {
                            progress.classList.remove('is-active');
                            progress.style.width = '0';
                        }, 160);
                    }
                }
            }

            function updateActiveLinks(urlStr) {
                var target = normalizePath(urlStr);
                document.querySelectorAll('.portal-nav-desktop a, .portal-mobile-nav a').forEach(function (a) {
                    if (a.hasAttribute('data-no-partial')) return;
                    a.classList.toggle('is-active', normalizePath(a.href) === target);
                });
            }

            function runScripts(sourceEl) {
                if (!scriptsHost) return;
                scriptsHost.innerHTML = '';
                if (!sourceEl) return;
                sourceEl.querySelectorAll('script').forEach(function (oldScript) {
                    var s = document.createElement('script');
                    if (oldScript.textContent) s.textContent = oldScript.textContent;
                    scriptsHost.appendChild(s);
                });
            }

            function fetchPortalPartial(url, signal) {
                return fetch(url, {
                    method: 'GET',
                    credentials: 'same-origin',
                    signal: signal,
                    headers: {
                        'X-MBG-Partial': '1',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }).then(function (res) {
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    return res.text().then(function (html) {
                        return { html: html, finalUrl: res.url || url };
                    });
                });
            }

            function fetchPortalPartialWithStatus(url, signal) {
                return fetch(url, {
                    method: 'GET',
                    credentials: 'same-origin',
                    signal: signal,
                    headers: {
                        'X-MBG-Partial': '1',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }).then(function (res) {
                    if (!res.ok) {
                        var httpErr = new Error('HTTP ' + res.status);
                        httpErr.httpStatus = res.status;
                        throw httpErr;
                    }
                    return res.text().then(function (html) {
                        return { html: html, finalUrl: res.url || url };
                    });
                });
            }

            function prefetch(url) {
                var key = normalizePath(url);
                var now = Date.now();
                var hit = cache.get(key);
                if (hit && (now - hit.time) < CACHE_TTL) return;
                var p = fetchPortalPartial(url).catch(function () {
                    cache.delete(key);
                    return null;
                });
                cache.set(key, { time: now, promise: p });
            }

            function renderPartial(res, pushHistory) {
                var doc = new DOMParser().parseFromString(res.html, 'text/html');
                var tmpl = doc.getElementById('mbg-portal-partial');
                if (!tmpl) {
                    window.location.href = res.finalUrl;
                    return;
                }
                var title = tmpl.getAttribute('data-title') || 'Posyandu Desa Alastengah — Layanan Informasi Program MBG';
                var resolved = tmpl.getAttribute('data-url') || res.finalUrl;

                mainEl.innerHTML = '';
                mainEl.appendChild(document.importNode(tmpl.content, true));
                document.title = title;
                updateActiveLinks(resolved);
                setDrawer(false);
                runScripts(doc.getElementById('mbg-portal-scripts'));

                if (pushHistory) {
                    window.history.pushState({ portalPartial: true, url: resolved }, '', resolved);
                }
                window.scrollTo({ top: 0, behavior: 'instant' });
                setLoading(false);
            }

            function navigatePortal(url, pushHistory) {
                if (activeCtrl) activeCtrl.abort();
                var key = normalizePath(url);
                var hit = cache.get(key);

                if (hit && (Date.now() - hit.time) < CACHE_TTL) {
                    setLoading(true);
                    hit.promise.then(function (res) {
                        if (res) {
                            renderPartial(res, pushHistory);
                        } else {
                            cache.delete(key);
                            navigatePortal(url, pushHistory);
                        }
                    });
                    return;
                }

                if (navigator.onLine === false && window.mbgNetworkGuard) {
                    window.mbgNetworkGuard.show({
                        mode: 'offline',
                        retry: function () { navigatePortal(url, pushHistory); }
                    });
                    return;
                }

                activeCtrl = new AbortController();
                setLoading(true);
                fetchPortalPartialWithStatus(url, activeCtrl.signal)
                    .then(function (res) {
                        cache.set(key, { time: Date.now(), promise: Promise.resolve(res) });
                        renderPartial(res, pushHistory);
                    })
                    .catch(function (err) {
                        if (err && err.name === 'AbortError') return;
                        setLoading(false);
                        if (window.mbgNetworkGuard) {
                            if (navigator.onLine === false || !err || !err.httpStatus) {
                                window.mbgNetworkGuard.show({
                                    mode: 'offline',
                                    retry: function () { navigatePortal(url, pushHistory); }
                                });
                                return;
                            }
                            if ([419, 429, 500, 502, 503, 504].indexOf(err.httpStatus) !== -1) {
                                window.mbgNetworkGuard.show({
                                    mode: 'server',
                                    statusCode: err.httpStatus,
                                    retry: function () { navigatePortal(url, pushHistory); }
                                });
                                return;
                            }
                        }
                        window.location.href = url;
                    });
            }

            // Prefetch otomatis saat hover / sentuh link portal + warm-up ringan halaman sebelah saat idle
            document.addEventListener('mouseover', function (e) {
                var link = e.target && e.target.closest ? e.target.closest('a') : null;
                if (isPortalLink(link, null) && normalizePath(link.href) !== normalizePath(window.location.href)) {
                    prefetch(link.href);
                }
            }, { passive: true });

            document.addEventListener('touchstart', function (e) {
                var link = e.target && e.target.closest ? e.target.closest('a') : null;
                if (isPortalLink(link, null) && normalizePath(link.href) !== normalizePath(window.location.href)) {
                    prefetch(link.href);
                }
            }, { passive: true });

            document.addEventListener('click', function (e) {
                var link = e.target && e.target.closest ? e.target.closest('a') : null;
                if (!isPortalLink(link, e)) return;
                e.preventDefault();
                if (normalizePath(link.href) === normalizePath(window.location.href)) {
                    setDrawer(false);
                    return;
                }
                navigatePortal(link.href, true);
            });

            // Warm-up prefetch ringan halaman portal sebelah saat browser idle (kecuali mode hemat data)
            var conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
            if (!conn || !conn.saveData) {
                var warmUp = function () {
                    var currentPath = normalizePath(window.location.href);
                    portalPaths.forEach(function (path) {
                        if (path !== currentPath) {
                            prefetch(window.location.origin + path);
                        }
                    });
                };
                if (typeof window.requestIdleCallback === 'function') {
                    window.requestIdleCallback(warmUp, { timeout: 2500 });
                } else {
                    setTimeout(warmUp, 1500);
                }
            }

            window.addEventListener('popstate', function () {
                if (portalPaths.indexOf(normalizePath(window.location.href)) !== -1) {
                    navigatePortal(window.location.href, false);
                }
            });
        })();
    </script>
    @include('partials.network-guard')
    <div id="portal-page-scripts">
        @stack('scripts')
    </div>
</body>
</html>
@endif
