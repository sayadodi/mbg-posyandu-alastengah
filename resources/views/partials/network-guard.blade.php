<style>
    /* Civic Editorial Network & Error Overlay — selaras tema Portal Posyandu Desa Alastengah */
    .mbg-net-pill {
        position: fixed;
        left: 50%;
        bottom: 20px;
        transform: translate(-50%, 140%);
        z-index: 10080;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        max-width: calc(100vw - 28px);
        padding: 11px 18px;
        border-radius: 9999px;
        background: #FDF3E3;
        color: #7C4D12;
        border: 1px solid rgba(198, 139, 67, 0.45);
        box-shadow: 0 10px 28px -8px rgba(27, 67, 50, 0.22);
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
        font-size: 13.5px;
        font-weight: 600;
        line-height: 1.35;
        opacity: 0;
        pointer-events: none;
        transition: transform 0.25s ease, opacity 0.25s ease;
    }
    .mbg-net-pill.is-visible {
        transform: translate(-50%, 0);
        opacity: 1;
        pointer-events: auto;
    }
    .mbg-net-pill.is-online {
        background: #E8F3EC;
        color: #1B4332;
        border-color: rgba(27, 67, 50, 0.3);
    }
    .mbg-net-pill-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: #C68B43;
        flex-shrink: 0;
        animation: mbgNetPulse 1.5s infinite;
    }
    .mbg-net-pill.is-online .mbg-net-pill-dot {
        background: #1B4332;
        animation: none;
    }
    @keyframes mbgNetPulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.4; transform: scale(0.82); }
    }

    .mbg-net-overlay {
        position: fixed;
        inset: 0;
        z-index: 10090;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background: rgba(242, 239, 231, 0.86);
        backdrop-filter: blur(6px);
        font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
    }
    [data-bs-theme="dark"] .mbg-net-overlay {
        background: rgba(15, 23, 20, 0.82);
    }
    .mbg-net-overlay.is-open {
        display: flex;
    }
    .mbg-net-card {
        width: 100%;
        max-width: 520px;
        background: #FFFFFF;
        color: #1D211F;
        border: 1px solid #D9D4C7;
        border-radius: 20px;
        box-shadow: 0 4px 12px rgba(27, 67, 50, 0.08), 0 22px 48px -16px rgba(27, 67, 50, 0.22);
        overflow: hidden;
        text-align: center;
    }
    [data-bs-theme="dark"] .mbg-net-card {
        background: #1C2320;
        color: #F2EFE7;
        border-color: #2E3B35;
    }
    .mbg-net-card-top {
        padding: 28px 26px 20px;
        background: linear-gradient(180deg, #FAF8F3 0%, #FFFFFF 100%);
        border-bottom: 1px solid #EFECE3;
    }
    [data-bs-theme="dark"] .mbg-net-card-top {
        background: linear-gradient(180deg, #212B26 0%, #1C2320 100%);
        border-bottom-color: #2A3630;
    }
    .mbg-net-icon {
        width: 68px;
        height: 68px;
        margin: 0 auto 14px;
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #FDF3E3;
        color: #8F5A16;
        border: 1px solid rgba(198, 139, 67, 0.28);
    }
    .mbg-net-overlay.is-danger .mbg-net-icon {
        background: #FBECEB;
        color: #9C352A;
        border-color: rgba(192, 92, 70, 0.28);
    }
    .mbg-net-badge {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 4px 12px;
        border-radius: 9999px;
        font-size: 11.5px;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        background: #FDF3E3;
        color: #8F5A16;
        margin-bottom: 12px;
    }
    .mbg-net-overlay.is-danger .mbg-net-badge {
        background: #FBECEB;
        color: #9C352A;
    }
    .mbg-net-title {
        margin: 0 0 8px;
        font-family: 'Playfair Display', Georgia, 'Times New Roman', serif;
        font-size: 1.5rem;
        font-weight: 700;
        line-height: 1.25;
        color: inherit;
    }
    .mbg-net-desc {
        margin: 0 auto;
        max-width: 44ch;
        font-size: 14px;
        line-height: 1.58;
        color: #5F6762;
    }
    [data-bs-theme="dark"] .mbg-net-desc {
        color: #B4BDB8;
    }
    .mbg-net-body {
        padding: 20px 26px 24px;
    }
    .mbg-net-live {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 7px 14px;
        border-radius: 10px;
        background: #F8F6F0;
        border: 1px solid #E5E0D3;
        color: #5F6762;
        font-size: 12.5px;
        font-weight: 600;
        margin-bottom: 18px;
    }
    [data-bs-theme="dark"] .mbg-net-live {
        background: #232D28;
        border-color: #32403A;
        color: #C5CEC9;
    }
    .mbg-net-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        justify-content: center;
    }
    .mbg-net-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        padding: 10px 18px;
        border-radius: 11px;
        font-family: inherit;
        font-size: 13.5px;
        font-weight: 600;
        cursor: pointer;
        border: 1px solid transparent;
        transition: background 0.16s ease, border-color 0.16s ease;
    }
    .mbg-net-btn-primary {
        background: #1B4332;
        color: #FFFFFF;
    }
    .mbg-net-btn-primary:hover {
        background: #133124;
    }
    .mbg-net-btn-outline {
        background: transparent;
        color: inherit;
        border-color: #D9D4C7;
    }
    .mbg-net-btn-outline:hover {
        background: #EAE6DC;
    }
    [data-bs-theme="dark"] .mbg-net-btn-outline {
        border-color: #3B4A43;
    }
    [data-bs-theme="dark"] .mbg-net-btn-outline:hover {
        background: #2A3630;
    }
    @media (max-width: 500px) {
        .mbg-net-actions { flex-direction: column; }
        .mbg-net-btn { width: 100%; }
    }
</style>

<div id="mbg-net-pill" class="mbg-net-pill" role="status" aria-live="polite">
    <span class="mbg-net-pill-dot" aria-hidden="true"></span>
    <span id="mbg-net-pill-text">Koneksi internet terputus · Halaman tetap aman, tunggu sinyal kembali.</span>
</div>

<div id="mbg-net-overlay" class="mbg-net-overlay" role="dialog" aria-modal="true" aria-labelledby="mbg-net-title">
    <div class="mbg-net-card">
        <div class="mbg-net-card-top">
            <div id="mbg-net-icon" class="mbg-net-icon" aria-hidden="true">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><line x1="2" y1="2" x2="22" y2="22"/><path d="M8.5 16.5a5 5 0 0 1 7 0"/><path d="M2 8.82a15 15 0 0 1 4.17-2.65"/><path d="M10.66 5c4.01-.36 8.14.9 11.34 3.76"/><path d="M16.85 11.25a10 10 0 0 1 2.22 1.68"/><path d="M5 13a10 10 0 0 1 5.24-2.76"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>
            </div>
            <div id="mbg-net-badge" class="mbg-net-badge">Koneksi Terputus</div>
            <h2 id="mbg-net-title" class="mbg-net-title">Jaringan Internet Sedang Terputus</h2>
            <p id="mbg-net-desc" class="mbg-net-desc">Halaman belum dapat dimuat karena sinyal internet sedang hilang atau tidak stabil. Tenang — data Anda sebelumnya tetap aman.</p>
        </div>
        <div class="mbg-net-body">
            <div id="mbg-net-live" class="mbg-net-live">
                <span class="mbg-net-pill-dot" aria-hidden="true"></span>
                <span id="mbg-net-live-text">Menunggu sinyal kembali (otomatis dimuat ulang)...</span>
            </div>
            <div class="mbg-net-actions">
                <button type="button" id="mbg-net-retry-btn" class="mbg-net-btn mbg-net-btn-primary">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                    Coba Muat Ulang
                </button>
                <button type="button" id="mbg-net-close-btn" class="mbg-net-btn mbg-net-btn-outline">
                    Tutup &amp; Tetap di Halaman Ini
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.mbgNetworkGuard) return;

        var pill = document.getElementById('mbg-net-pill');
        var pillText = document.getElementById('mbg-net-pill-text');
        var overlay = document.getElementById('mbg-net-overlay');
        var badgeEl = document.getElementById('mbg-net-badge');
        var titleEl = document.getElementById('mbg-net-title');
        var descEl = document.getElementById('mbg-net-desc');
        var liveWrap = document.getElementById('mbg-net-live');
        var liveText = document.getElementById('mbg-net-live-text');
        var retryBtn = document.getElementById('mbg-net-retry-btn');
        var closeBtn = document.getElementById('mbg-net-close-btn');

        var pendingRetry = null;
        var pillTimer = null;

        var httpGuide = {
            403: { badge: 'Kode HTTP 403 · Akses Dibatasi', title: 'Akses ke Halaman Ini Dibatasi', desc: 'Akun Anda tidak memiliki wewenang untuk membuka menu atau aksi ini.', danger: false },
            404: { badge: 'Kode HTTP 404 · Tidak Ditemukan', title: 'Halaman atau Data Tidak Ditemukan', desc: 'Alamat yang dituju mungkin sudah berubah atau data telah dihapus sebelumnya.', danger: false },
            419: { badge: 'Kode HTTP 419 · Sesi Kedaluwarsa', title: 'Sesi Halaman Telah Berakhir', desc: 'Halaman terbuka terlalu lama sehingga kunci keamanan sesi perlu diperbarui. Klik muat ulang lalu ulangi aksi Anda.', danger: false },
            429: { badge: 'Kode HTTP 429 · Terlalu Cepat', title: 'Terlalu Banyak Permintaan', desc: 'Mohon tunggu sekitar 1 menit tanpa menekan tombol berulang kali, lalu coba muat ulang.', danger: false },
            500: { badge: 'Kode HTTP 500 · Kendala Server', title: 'Terjadi Kendala di Server Aplikasi', desc: 'Sistem mengalami kendala sementara saat memproses permintaan. Data yang sudah tersimpan tetap aman.', danger: true },
            502: { badge: 'Kode HTTP 502 · Server Sibuk', title: 'Koneksi ke Server Terganggu Sementara', desc: 'Server sedang sibuk memproses antrean. Tunggu beberapa detik lalu klik Coba Muat Ulang.', danger: true },
            503: { badge: 'Kode HTTP 503 · Pemeliharaan', title: 'Aplikasi Sedang Pemeliharaan Singkat', desc: 'Sistem sedang diperbarui sebentar. Silakan tunggu 1–2 menit lalu coba kembali.', danger: false },
            504: { badge: 'Kode HTTP 504 · Waktu Habis', title: 'Respon Server Terlalu Lama', desc: 'Jaringan atau server sedang melambat. Klik Coba Muat Ulang beberapa saat lagi.', danger: true }
        };

        function showPill(isOnline, message) {
            if (!pill || !pillText) return;
            clearTimeout(pillTimer);
            pill.classList.toggle('is-online', !!isOnline);
            pillText.textContent = message;
            pill.classList.add('is-visible');
            if (isOnline) {
                pillTimer = setTimeout(function () {
                    pill.classList.remove('is-visible');
                }, 3200);
            }
        }

        function hideOverlay() {
            if (overlay) overlay.classList.remove('is-open');
        }

        function showOverlay(opts) {
            if (!overlay) return;
            var cfg = opts || {};
            var mode = cfg.mode || 'offline';
            pendingRetry = typeof cfg.retry === 'function' ? cfg.retry : null;

            overlay.classList.remove('is-danger');

            if (mode === 'form-offline') {
                badgeEl.textContent = 'Sinyal Terputus';
                titleEl.textContent = 'Belum Bisa Menyimpan — Koneksi Terputus';
                descEl.textContent = 'Isian formulir Anda tetap utuh dan tidak hilang. Mohon tunggu sinyal internet kembali, lalu tekan tombol Simpan sekali lagi.';
                if (liveWrap) liveWrap.style.display = 'inline-flex';
                if (liveText) liveText.textContent = 'Menunggu sinyal internet kembali...';
                if (retryBtn) retryBtn.style.display = pendingRetry ? 'inline-flex' : 'none';
            } else if (mode === 'server') {
                var code = parseInt(cfg.statusCode, 10) || 500;
                var info = httpGuide[code] || {
                    badge: 'Kode HTTP ' + code,
                    title: 'Permintaan Belum Berhasil Diproses',
                    desc: 'Terjadi kendala saat menghubungi server (HTTP ' + code + '). Data yang sudah tersimpan tetap aman.',
                    danger: code >= 500
                };
                if (info.danger) overlay.classList.add('is-danger');
                badgeEl.textContent = info.badge;
                titleEl.textContent = info.title;
                descEl.textContent = info.desc;
                if (liveWrap) liveWrap.style.display = 'none';
                if (retryBtn) retryBtn.style.display = 'inline-flex';
            } else {
                badgeEl.textContent = 'Koneksi Terputus';
                titleEl.textContent = 'Jaringan Internet Sedang Terputus';
                descEl.textContent = 'Halaman belum dapat dimuat karena sinyal internet di perangkat Anda sedang hilang atau tidak stabil. Tenang — data sebelumnya tetap aman.';
                if (liveWrap) liveWrap.style.display = 'inline-flex';
                if (liveText) liveText.textContent = 'Menunggu sinyal kembali (otomatis dimuat ulang)...';
                if (retryBtn) retryBtn.style.display = 'inline-flex';
            }

            overlay.classList.add('is-open');
        }

        if (retryBtn) {
            retryBtn.addEventListener('click', function () {
                if (!navigator.onLine) {
                    showPill(false, 'Perangkat masih offline — periksa Wi-Fi atau paket data Anda.');
                    return;
                }
                var fn = pendingRetry;
                pendingRetry = null;
                hideOverlay();
                if (typeof fn === 'function') {
                    fn();
                } else {
                    window.location.reload();
                }
            });
        }

        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                pendingRetry = null;
                hideOverlay();
            });
        }

        window.addEventListener('offline', function () {
            showPill(false, 'Koneksi internet terputus · Halaman tetap aman, tunggu sinyal kembali.');
        });

        window.addEventListener('online', function () {
            showPill(true, 'Koneksi internet terhubung kembali.');
            if (overlay && overlay.classList.contains('is-open') && typeof pendingRetry === 'function') {
                var fn = pendingRetry;
                pendingRetry = null;
                hideOverlay();
                fn();
            }
        });

        if (navigator.onLine === false) {
            showPill(false, 'Perangkat sedang offline · Periksa koneksi internet Anda.');
        }

        // Lindungi submit form saat perangkat sedang offline agar isian kader tidak hilang ke layar "No Internet"
        document.addEventListener('submit', function (event) {
            if (event.defaultPrevented) return;
            if (navigator.onLine === false) {
                event.preventDefault();
                showOverlay({ mode: 'form-offline' });
            }
        }, true);

        window.mbgNetworkGuard = {
            show: showOverlay,
            hide: hideOverlay,
            showPill: showPill
        };
    })();
</script>
