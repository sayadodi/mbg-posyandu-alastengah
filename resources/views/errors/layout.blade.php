<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
    <title>HTTP {{ $code ?? 500 }} — {{ $title ?? 'Terjadi Kendala' }} · Posyandu Desa Alastengah</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/brand/logo-mark.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --err-bg: #F2EFE7;
            --err-card: #FFFFFF;
            --err-subtle: #EAE6DC;
            --err-border: #D9D4C7;
            --err-primary: #1B4332;
            --err-primary-hover: #133124;
            --err-ochre: #C68B43;
            --err-ochre-bg: #FDF3E3;
            --err-ochre-text: #8F5A16;
            --err-terracotta: #C05C46;
            --err-terracotta-bg: #FBECEB;
            --err-terracotta-text: #9C352A;
            --err-green-bg: #E8F3EC;
            --err-text: #1D211F;
            --err-muted: #5F6762;
            --err-display: 'Playfair Display', Georgia, 'Times New Roman', serif;
            --err-sans: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
        }
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: var(--err-bg);
            color: var(--err-text);
            font-family: var(--err-sans);
            font-size: 15px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }
        .err-header {
            background: rgba(255, 255, 255, 0.88);
            border-bottom: 1px solid var(--err-border);
            backdrop-filter: blur(8px);
        }
        .err-header-inner {
            max-width: 1080px;
            margin: 0 auto;
            padding: 14px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .err-brand {
            display: inline-flex;
            align-items: center;
            gap: 11px;
            text-decoration: none;
            color: var(--err-text);
        }
        .err-brand-logo {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            flex-shrink: 0;
        }
        .err-brand-title {
            display: block;
            font-weight: 700;
            font-size: 14.5px;
            line-height: 1.2;
            color: var(--err-primary);
        }
        .err-brand-sub {
            display: block;
            font-size: 11.5px;
            color: var(--err-muted);
        }
        .err-main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 18px 44px;
        }
        .err-card {
            width: 100%;
            max-width: 610px;
            background: var(--err-card);
            border: 1px solid var(--err-border);
            border-radius: 20px;
            box-shadow: 0 2px 8px rgba(27, 67, 50, 0.05), 0 14px 36px -12px rgba(27, 67, 50, 0.11);
            overflow: hidden;
        }
        .err-card-top {
            padding: 32px 30px 24px;
            text-align: center;
            background: linear-gradient(180deg, #FAF8F3 0%, #FFFFFF 100%);
            border-bottom: 1px solid #EFECE3;
        }
        .err-icon-wrap {
            width: 76px;
            height: 76px;
            margin: 0 auto 16px;
            border-radius: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid transparent;
        }
        .err-tone-ochre .err-icon-wrap {
            background: var(--err-ochre-bg);
            color: var(--err-ochre-text);
            border-color: rgba(198, 139, 67, 0.25);
        }
        .err-tone-terracotta .err-icon-wrap {
            background: var(--err-terracotta-bg);
            color: var(--err-terracotta-text);
            border-color: rgba(192, 92, 70, 0.25);
        }
        .err-tone-forest .err-icon-wrap {
            background: var(--err-green-bg);
            color: var(--err-primary);
            border-color: rgba(27, 67, 50, 0.2);
        }
        .err-code-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 13px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            margin-bottom: 14px;
        }
        .err-tone-ochre .err-code-pill { background: var(--err-ochre-bg); color: var(--err-ochre-text); }
        .err-tone-terracotta .err-code-pill { background: var(--err-terracotta-bg); color: var(--err-terracotta-text); }
        .err-tone-forest .err-code-pill { background: var(--err-green-bg); color: var(--err-primary); }
        .err-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: currentColor;
        }
        .err-title {
            margin: 0 0 10px;
            font-family: var(--err-display);
            font-size: clamp(1.45rem, 3.6vw, 1.9rem);
            font-weight: 700;
            line-height: 1.25;
            color: var(--err-text);
        }
        .err-desc {
            margin: 0 auto;
            max-width: 48ch;
            color: var(--err-muted);
            font-size: 14.8px;
        }
        .err-card-body {
            padding: 24px 30px 28px;
        }
        .err-guide {
            background: #F8F6F0;
            border: 1px solid #E5E0D3;
            border-radius: 13px;
            padding: 16px 18px;
            margin-bottom: 22px;
        }
        .err-guide-title {
            font-size: 12.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--err-primary);
            margin: 0 0 8px;
        }
        .err-guide-list {
            margin: 0;
            padding-left: 18px;
            color: var(--err-text);
            font-size: 13.8px;
        }
        .err-guide-list li { margin-bottom: 5px; }
        .err-guide-list li:last-child { margin-bottom: 0; }
        .err-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }
        .err-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 20px;
            border-radius: 11px;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: background 0.16s ease, border-color 0.16s ease, transform 0.12s ease;
        }
        .err-btn:active { transform: translateY(1px); }
        .err-btn-primary {
            background: var(--err-primary);
            color: #FFFFFF;
        }
        .err-btn-primary:hover { background: var(--err-primary-hover); color: #FFFFFF; }
        .err-btn-outline {
            background: #FFFFFF;
            color: var(--err-text);
            border-color: var(--err-border);
        }
        .err-btn-outline:hover { background: var(--err-subtle); }
        .err-meta {
            margin-top: 22px;
            padding-top: 16px;
            border-top: 1px dashed var(--err-border);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 12px;
            color: var(--err-muted);
        }
        .err-meta code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 11.5px;
            background: var(--err-subtle);
            color: var(--err-text);
            padding: 2px 7px;
            border-radius: 6px;
        }
        .err-copy-btn {
            background: transparent;
            border: 1px solid var(--err-border);
            color: var(--err-primary);
            border-radius: 8px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
        }
        .err-copy-btn:hover { background: var(--err-green-bg); border-color: var(--err-primary); }
        .err-footer {
            text-align: center;
            padding: 16px 20px 24px;
            font-size: 12.5px;
            color: var(--err-muted);
        }
        @media (max-width: 540px) {
            .err-card-top { padding: 26px 20px 20px; }
            .err-card-body { padding: 20px; }
            .err-actions { flex-direction: column; }
            .err-btn { width: 100%; }
        }
    </style>
</head>
@php
    $statusCode = (int) ($code ?? 500);
    $toneClass = 'err-tone-' . ($tone ?? ($statusCode >= 500 ? 'terracotta' : 'ochre'));
    $isAuthenticated = false;
    $isDevMonitorOnly = false;
    try {
        $isAuthenticated = auth()->check();
        $isDevMonitorOnly = $isAuthenticated && auth()->user()?->isDeveloper() && ! auth()->user()?->hasDeveloperFullAccess();
    } catch (\Throwable) {
        $isAuthenticated = false;
    }
    $homeUrl = $isDevMonitorOnly ? url('/dev/monitor') : ($isAuthenticated ? url('/dashboard') : url('/'));
    $homeLabel = $isDevMonitorOnly ? 'Ke Panel Developer' : ($isAuthenticated ? 'Ke Dashboard Petugas' : 'Kembali ke Beranda');
    $occurredAt = now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB';
    $requestPath = '/' . ltrim((string) request()->path(), '/');
@endphp
<body class="{{ $toneClass }}">
    <header class="err-header">
        <div class="err-header-inner">
            <a href="{{ $homeUrl }}" class="err-brand">
                <img src="{{ asset('assets/brand/logo-mark.svg') }}"
                     alt="Logo Posyandu Desa Alastengah"
                     width="34"
                     height="34"
                     class="err-brand-logo"
                     onerror="this.style.display='none'">
                <span>
                    <span class="err-brand-title">Posyandu Desa Alastengah</span>
                    <span class="err-brand-sub">Layanan Informasi &amp; Manajemen MBG</span>
                </span>
            </a>
            <a href="{{ $homeUrl }}" class="err-copy-btn" style="text-decoration:none;">{{ $homeLabel }}</a>
        </div>
    </header>

    <main class="err-main">
        <section class="err-card" aria-labelledby="err-heading">
            <div class="err-card-top">
                <div class="err-icon-wrap" aria-hidden="true">
                    {!! $iconSvg ?? '<svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>' !!}
                </div>

                <div class="err-code-pill">
                    <span class="err-dot"></span>
                    Kode HTTP {{ $statusCode }}{{ ! empty($shortCodeLabel) ? ' · ' . $shortCodeLabel : '' }}
                </div>

                <h1 id="err-heading" class="err-title">{{ $title ?? 'Terjadi Kendala Sementara' }}</h1>
                <p class="err-desc">{{ $description ?? 'Permintaan belum dapat diproses saat ini. Data yang sudah tersimpan sebelumnya tetap aman.' }}</p>
            </div>

            <div class="err-card-body">
                @if (! empty($steps))
                    <div class="err-guide">
                        <p class="err-guide-title">Langkah yang bisa dilakukan</p>
                        <ul class="err-guide-list">
                            @foreach ($steps as $step)
                                <li>{{ $step }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="err-actions">
                    @if (! empty($showReload))
                        <button type="button" class="err-btn err-btn-primary" onclick="window.location.reload()">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                            Muat Ulang Halaman
                        </button>
                    @else
                        <a href="{{ $homeUrl }}" class="err-btn err-btn-primary">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                            {{ $homeLabel }}
                        </a>
                    @endif

                    @if (! empty($showReload))
                        <a href="{{ $homeUrl }}" class="err-btn err-btn-outline">
                            {{ $homeLabel }}
                        </a>
                    @else
                        <button type="button" class="err-btn err-btn-outline" onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = '{{ $homeUrl }}'; }">
                            &larr; Kembali Sebelumnya
                        </button>
                    @endif
                </div>

                <div class="err-meta">
                    <div>
                        Info untuk Admin: <code>HTTP {{ $statusCode }}</code> &middot; <span>{{ $occurredAt }}</span> &middot; <code>{{ $requestPath }}</code>
                    </div>
                    <button type="button" id="err-copy-btn" class="err-copy-btn" onclick="copyErrorInfo()">Salin Info</button>
                </div>
            </div>
        </section>
    </main>

    <footer class="err-footer">
        Posyandu Desa Alastengah &middot; Program Makan Bergizi Gratis (MBG)
    </footer>

    <script>
        function copyErrorInfo() {
            var summary = 'Laporan Kendala Posyandu Desa Alastengah\nKode: HTTP {{ $statusCode }} ({{ addslashes($shortCodeLabel ?? ($title ?? "Error")) }})\nWaktu: {{ $occurredAt }}\nHalaman: ' + window.location.href;
            var btn = document.getElementById('err-copy-btn');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(summary).then(function () {
                    if (btn) {
                        btn.textContent = '✓ Tersalin';
                        setTimeout(function () { btn.textContent = 'Salin Info'; }, 2200);
                    }
                }).catch(function () {});
            }
        }
    </script>
</body>
</html>
