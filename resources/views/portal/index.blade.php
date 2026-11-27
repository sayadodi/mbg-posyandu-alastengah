@extends('portal.layout')

@section('title', 'Posyandu Desa Alastengah — Layanan Informasi Program MBG')

@section('content')
    @php
        $catImages = [
            'bumil' => asset('assets/illustrations/cat-ibu-hamil.webp'),
            'busui' => asset('assets/illustrations/cat-ibu-menyusui.webp'),
            'batita' => asset('assets/illustrations/cat-batita.webp'),
            'balita' => asset('assets/illustrations/cat-balita.webp'),
        ];
        $statusImages = [
            'AKTIF' => asset('assets/status/status-aktif.webp'),
            'VERIFIKASI' => asset('assets/status/status-verifikasi.webp'),
            'BELUM_TERDAFTAR' => asset('assets/status/status-belum.webp'),
        ];
    @endphp

    {{-- Hero + Form Verifikasi NIK (2 Kolom Asimetris 7 / 5) --}}
    <section class="portal-hero">
        <div class="portal-container">
            <div class="hero-grid">
                <div class="hero-col-left">
                    <div class="eyebrow">
                        <span class="eyebrow-dot" aria-hidden="true"></span>
                        LAYANAN RESMI POSYANDU &middot; DESA ALASTENGAH
                    </div>

                    <h1 class="hero-heading">
                        Layanan Informasi Penerima <em>Makan Bergizi Gratis</em>
                    </h1>

                    <p class="hero-sub">
                        Verifikasi status kepesertaan Ibu Hamil, Ibu Menyusui, Batita, dan Balita secara mandiri menggunakan 16 digit NIK sesuai Kartu Keluarga, KTP, atau KIA.
                    </p>

                    <div class="lookup-card">
                        <form id="portal-check-form" method="POST" action="{{ route('portal.check') }}" novalidate>
                            @csrf
                            <input type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0;">
                            <div class="lookup-head">
                                <label for="portal-nik" class="lookup-label">Nomor Induk Kependudukan (16 Digit)</label>
                                <span id="portal-nik-counter" class="nik-counter tabular">0 / 16</span>
                            </div>

                            <div class="lookup-row">
                                <div class="nik-input-wrap">
                                    <input type="text"
                                           id="portal-nik"
                                           name="nik"
                                           value="{{ old('nik') }}"
                                           inputmode="numeric"
                                           autocomplete="off"
                                           maxlength="16"
                                           pattern="[0-9]{16}"
                                           placeholder="Masukkan 16 digit NIK..."
                                           class="nik-input tabular"
                                           required>
                                    <button type="button" id="portal-nik-clear" class="nik-clear" aria-label="Hapus NIK">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                                    </button>
                                </div>
                                <button type="submit" id="portal-submit-btn" class="lookup-submit">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                                    <span>Periksa Status</span>
                                </button>
                            </div>

                            <div class="nik-segments" aria-hidden="true">
                                <div class="nik-seg-track"><span class="nik-seg-fill" id="seg-1"></span></div>
                                <div class="nik-seg-track"><span class="nik-seg-fill" id="seg-2"></span></div>
                                <div class="nik-seg-track"><span class="nik-seg-fill" id="seg-3"></span></div>
                                <div class="nik-seg-track"><span class="nik-seg-fill" id="seg-4"></span></div>
                            </div>

                            <div id="portal-inline-error" class="lookup-msg-error" role="alert" style="{{ $errors->has('nik') ? '' : 'display:none;' }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
                                <span id="portal-inline-error-text">{{ $errors->first('nik') }}</span>
                            </div>

                            <div class="lookup-privacy">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                <span>Demi privasi, hasil pencarian hanya menampilkan status keaktifan, kategori, wilayah Posyandu, serta nama &amp; NIK tersamarkan. Tanggal lahir dan data kesehatan tidak ditampilkan.</span>
                            </div>
                        </form>
                    </div>

                    {{-- Mount point hasil pencarian (AJAX tanpa reload + SSR fallback) --}}
                    <div id="hasil-cek" class="result-mount" aria-live="polite">
                        @if ($result)
                            @php
                                $st = $result['status'] ?? 'BELUM_TERDAFTAR';
                                $stateClass = $st === 'AKTIF' ? 'state-aktif' : ($st === 'VERIFIKASI' ? 'state-verifikasi' : 'state-belum');
                                $statusImg = $statusImages[$st] ?? $statusImages['BELUM_TERDAFTAR'];
                                $catImg = ! empty($result['kategori_kode']) ? ($catImages[$result['kategori_kode']] ?? null) : null;
                            @endphp
                            <div class="result-card {{ $stateClass }}">
                                <div class="print-proof-kop">
                                    <img src="{{ asset('assets/brand/logo-emblem.png') }}" alt="Logo Posyandu Desa Alastengah">
                                    <div>
                                        <div style="font-size:11px;font-weight:700;letter-spacing:0.06em;color:#C68B43;text-transform:uppercase;">Bukti Pengecekan Status MBG</div>
                                        <div style="font-family:var(--font-display);font-size:18px;font-weight:700;color:#1B4332;">Posyandu Desa Alastengah</div>
                                    </div>
                                </div>
                                <div class="result-header">
                                    <img src="{{ $statusImg }}" alt="Ilustrasi status {{ $result['status_label'] }}" class="result-status-img">
                                    <div>
                                        <span class="result-pill">{{ $st === 'AKTIF' ? 'Terdaftar Aktif' : ($st === 'VERIFIKASI' ? 'Proses Verifikasi' : 'Belum Terdaftar') }}</span>
                                        <h2 class="result-title">{{ $result['status_label'] }}</h2>
                                    </div>
                                </div>
                                <div class="result-body">
                                    @if ($st !== 'BELUM_TERDAFTAR')
                                        <div class="result-grid">
                                            <div>
                                                <div class="result-field-label">Nama Tersamarkan</div>
                                                <div class="result-field-value">{{ $result['masked_name'] }}</div>
                                            </div>
                                            <div>
                                                <div class="result-field-label">NIK Tersamarkan</div>
                                                <div class="result-field-value tabular">{{ $result['masked_nik'] }}</div>
                                            </div>
                                            <div>
                                                <div class="result-field-label">Kategori Sasaran</div>
                                                <div class="result-field-value">
                                                    <span class="result-cat-inline">
                                                        @if ($catImg)
                                                            <img src="{{ $catImg }}" alt="{{ $result['kategori'] }}" class="result-cat-thumb">
                                                        @endif
                                                        <span>{{ $result['kategori'] }}</span>
                                                    </span>
                                                </div>
                                            </div>
                                            <div>
                                                <div class="result-field-label">Wilayah Posyandu / Dusun</div>
                                                <div class="result-field-value">{{ $result['wilayah_posyandu'] }}</div>
                                            </div>
                                        </div>
                                        <p class="result-note">{{ $result['keterangan'] }} (Pembaruan: <strong>{{ $result['updated_at'] }}</strong>)</p>
                                    @else
                                        <div class="result-field-label">NIK Diperiksa (Tersamarkan)</div>
                                        <div class="result-field-value tabular">{{ $result['masked_nik'] }}</div>
                                        <p class="result-note">{{ $result['keterangan'] }}</p>
                                        <ul class="result-solutions">
                                            <li><strong>Periksa ulang 16 digit NIK</strong> sesuai yang tertera pada Kartu Keluarga, KTP, atau KIA anak.</li>
                                            <li><strong>Hubungi kader Posyandu dusun setempat</strong> dengan membawa fotokopi KK/KIA untuk pendaftaran atau pembaruan data.</li>
                                        </ul>
                                    @endif

                                    <div class="result-actions">
                                        @if ($st === 'AKTIF')
                                            <button type="button" class="portal-btn-outline" onclick="window.print()">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg>
                                                Simpan / Cetak Bukti Status
                                            </button>
                                        @else
                                            <span></span>
                                        @endif
                                        <button type="button" class="portal-btn-outline" onclick="resetPortalNik()">Periksa NIK Lainnya</button>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Kolom Kanan: Kartu Ilustrasi Editorial --}}
                <div class="hero-col-right">
                    <figure class="editorial-card">
                        <div class="editorial-img-wrap">
                            <img src="{{ asset('assets/illustrations/hero-posyandu.webp') }}"
                                 alt="Ilustrasi kader Posyandu Desa Alastengah mendampingi ibu, balita, dan sajian Makan Bergizi Gratis"
                                 width="1000"
                                 height="750"
                                 fetchpriority="high"
                                 decoding="async">
                        </div>
                        <figcaption class="editorial-caption">
                            <span>Pendataan terpadu Ibu Hamil, Ibu Menyusui, Batita, dan Balita.</span>
                            <span class="editorial-tag">DESA ALASTENGAH</span>
                        </figcaption>
                    </figure>
                </div>
            </div>
        </div>
    </section>

    {{-- Ringkasan 4 Kategori Sasaran dengan Ilustrasi Kustom --}}
    <section class="portal-section">
        <div class="portal-container">
            <div class="section-header">
                <div>
                    <div class="section-kicker">Cakupan Program Desa Alastengah</div>
                    <h2 class="section-heading">Kategori Sasaran Aktif</h2>
                    <p class="section-sub">Rekapitulasi agregat tanpa data pribadi &middot; Diperbarui {{ $lastUpdatedLabel }}</p>
                </div>
                <a href="{{ route('portal.cakupan') }}" class="portal-btn-outline">
                    Lihat Rincian per Dusun
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </a>
            </div>

            <div class="category-grid">
                @foreach ($kategoriStats as $kat)
                    <div class="category-card">
                        <img src="{{ $catImages[$kat->kode] ?? $catImages['balita'] }}"
                             alt="Ilustrasi kategori {{ $kat->nama }}"
                             width="96"
                             height="96"
                             loading="lazy"
                             class="category-img">
                        <h3 class="category-name">{{ $kat->nama }}</h3>
                        <div class="category-count tabular">{{ number_format($kat->penerima_count) }}</div>
                        <div class="category-meta">
                            @switch($kat->kode)
                                @case('bumil') Masa kehamilan @break
                                @case('busui') Ibu &amp; anak &le; 24 bln @break
                                @case('batita') Bawah tiga tahun @break
                                @default Usia 6–59 bulan
                            @endswitch
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        var apiUrl = @json(route('portal.api.check'));
        var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        var emblemUrl = @json(asset('assets/brand/logo-emblem.png'));
        var statusImgs = {
            AKTIF: @json(asset('assets/status/status-aktif.webp')),
            VERIFIKASI: @json(asset('assets/status/status-verifikasi.webp')),
            BELUM_TERDAFTAR: @json(asset('assets/status/status-belum.webp'))
        };
        var catImgs = {
            bumil: @json(asset('assets/illustrations/cat-ibu-hamil.webp')),
            busui: @json(asset('assets/illustrations/cat-ibu-menyusui.webp')),
            batita: @json(asset('assets/illustrations/cat-batita.webp')),
            balita: @json(asset('assets/illustrations/cat-balita.webp'))
        };

        var input = document.getElementById('portal-nik');
        var counter = document.getElementById('portal-nik-counter');
        var clearBtn = document.getElementById('portal-nik-clear');
        var form = document.getElementById('portal-check-form');
        var submitBtn = document.getElementById('portal-submit-btn');
        var errBox = document.getElementById('portal-inline-error');
        var errText = document.getElementById('portal-inline-error-text');
        var mount = document.getElementById('hasil-cek');
        var segs = [
            document.getElementById('seg-1'),
            document.getElementById('seg-2'),
            document.getElementById('seg-3'),
            document.getElementById('seg-4')
        ];

        function showError(msg) {
            if (!errBox || !errText) return;
            errText.textContent = msg;
            errBox.style.display = 'flex';
        }

        function clearError() {
            if (errBox) errBox.style.display = 'none';
        }

        function escapeHtml(str) {
            return String(str == null ? '' : str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function syncNik() {
            if (!input) return;
            var digits = (input.value || '').replace(/\D/g, '').slice(0, 16);
            if (input.value !== digits) input.value = digits;
            var len = digits.length;

            if (counter) {
                counter.textContent = len + ' / 16';
                counter.classList.remove('is-partial', 'is-complete');
                if (len === 16) counter.classList.add('is-complete');
                else if (len > 0) counter.classList.add('is-partial');
            }

            if (clearBtn) clearBtn.classList.toggle('is-visible', len > 0);
            if (len === 16) clearError();

            for (var i = 0; i < 4; i++) {
                if (!segs[i]) continue;
                var fill = Math.max(0, Math.min(4, len - i * 4)) * 25;
                segs[i].style.width = fill + '%';
            }
        }

        function renderSkeleton() {
            if (!mount) return;
            mount.innerHTML =
                '<div class="skeleton-card">' +
                    '<div class="skeleton-line" style="width:38%;height:16px;"></div>' +
                    '<div class="skeleton-line" style="width:65%;height:22px;"></div>' +
                    '<div class="skeleton-line" style="width:100%;height:14px;margin-top:18px;"></div>' +
                    '<div class="skeleton-line" style="width:82%;height:14px;"></div>' +
                '</div>';
        }

        function renderResult(data) {
            if (!mount) return;
            var st = data.status || 'BELUM_TERDAFTAR';
            var stateClass = st === 'AKTIF' ? 'state-aktif' : (st === 'VERIFIKASI' ? 'state-verifikasi' : 'state-belum');
            var pillText = st === 'AKTIF' ? 'Terdaftar Aktif' : (st === 'VERIFIKASI' ? 'Proses Verifikasi' : 'Belum Terdaftar');
            var statusImg = statusImgs[st] || statusImgs.BELUM_TERDAFTAR;
            var catImg = data.kategori_kode && catImgs[data.kategori_kode] ? catImgs[data.kategori_kode] : null;

            var bodyHtml = '';
            if (st !== 'BELUM_TERDAFTAR') {
                bodyHtml =
                    '<div class="result-grid">' +
                        '<div>' +
                            '<div class="result-field-label">Nama Tersamarkan</div>' +
                            '<div class="result-field-value">' + escapeHtml(data.masked_name) + '</div>' +
                        '</div>' +
                        '<div>' +
                            '<div class="result-field-label">NIK Tersamarkan</div>' +
                            '<div class="result-field-value tabular">' + escapeHtml(data.masked_nik) + '</div>' +
                        '</div>' +
                        '<div>' +
                            '<div class="result-field-label">Kategori Sasaran</div>' +
                            '<div class="result-field-value"><span class="result-cat-inline">' +
                                (catImg ? '<img src="' + catImg + '" alt="' + escapeHtml(data.kategori) + '" class="result-cat-thumb">' : '') +
                                '<span>' + escapeHtml(data.kategori) + '</span>' +
                            '</span></div>' +
                        '</div>' +
                        '<div>' +
                            '<div class="result-field-label">Wilayah Posyandu / Dusun</div>' +
                            '<div class="result-field-value">' + escapeHtml(data.wilayah_posyandu) + '</div>' +
                        '</div>' +
                    '</div>' +
                    '<p class="result-note">' + escapeHtml(data.keterangan) +
                        (data.updated_at ? ' (Pembaruan: <strong>' + escapeHtml(data.updated_at) + '</strong>)' : '') +
                    '</p>';
            } else {
                bodyHtml =
                    '<div class="result-field-label">NIK Diperiksa (Tersamarkan)</div>' +
                    '<div class="result-field-value tabular">' + escapeHtml(data.masked_nik) + '</div>' +
                    '<p class="result-note">' + escapeHtml(data.keterangan) + '</p>' +
                    '<ul class="result-solutions">' +
                        '<li><strong>Periksa ulang 16 digit NIK</strong> sesuai yang tertera pada Kartu Keluarga, KTP, atau KIA anak.</li>' +
                        '<li><strong>Hubungi kader Posyandu dusun setempat</strong> dengan membawa fotokopi KK/KIA untuk pendaftaran atau pembaruan data.</li>' +
                    '</ul>';
            }

            var printBtn = st === 'AKTIF'
                ? '<button type="button" class="portal-btn-outline" onclick="window.print()">' +
                    '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg>' +
                    'Simpan / Cetak Bukti Status' +
                  '</button>'
                : '<span></span>';

            mount.innerHTML =
                '<div class="result-card ' + stateClass + '">' +
                    '<div class="print-proof-kop">' +
                        '<img src="' + emblemUrl + '" alt="Logo Posyandu Desa Alastengah">' +
                        '<div>' +
                            '<div style="font-size:11px;font-weight:700;letter-spacing:0.06em;color:#C68B43;text-transform:uppercase;">Bukti Pengecekan Status MBG</div>' +
                            '<div style="font-family:var(--font-display);font-size:18px;font-weight:700;color:#1B4332;">Posyandu Desa Alastengah</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="result-header">' +
                        '<img src="' + statusImg + '" alt="Ilustrasi status ' + escapeHtml(data.status_label) + '" class="result-status-img">' +
                        '<div>' +
                            '<span class="result-pill">' + pillText + '</span>' +
                            '<h2 class="result-title">' + escapeHtml(data.status_label) + '</h2>' +
                        '</div>' +
                    '</div>' +
                    '<div class="result-body">' +
                        bodyHtml +
                        '<div class="result-actions">' +
                            printBtn +
                            '<button type="button" class="portal-btn-outline" onclick="resetPortalNik()">Periksa NIK Lainnya</button>' +
                        '</div>' +
                    '</div>' +
                '</div>';

            mount.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        if (input) {
            input.addEventListener('input', syncNik);
            syncNik();
        }

        if (clearBtn && input) {
            clearBtn.addEventListener('click', function () {
                input.value = '';
                clearError();
                syncNik();
                input.focus();
            });
        }

        window.resetPortalNik = function () {
            if (input) {
                input.value = '';
                syncNik();
                input.scrollIntoView({ behavior: 'smooth', block: 'center' });
                setTimeout(function () { input.focus(); }, 200);
            }
            if (mount) mount.innerHTML = '';
            clearError();
        };

        if (form && window.fetch) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                syncNik();
                var nik = input ? input.value : '';

                if (nik.length !== 16) {
                    showError('Mohon masukkan tepat 16 digit angka NIK sesuai KK, KTP, atau KIA.');
                    if (input) input.focus();
                    return;
                }

                clearError();
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.querySelector('span').textContent = 'Memeriksa...';
                }
                renderSkeleton();

                fetch(apiUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ nik: nik })
                })
                .then(function (res) {
                    if (res.status === 429) {
                        throw new Error('Terlalu banyak permintaan pengecekan. Mohon tunggu 1 menit lalu coba kembali.');
                    }
                    return res.json().then(function (json) {
                        if (!res.ok) {
                            var msg = (json && json.errors && json.errors.nik && json.errors.nik[0])
                                || (json && json.message)
                                || 'Data NIK tidak dapat diproses. Silakan periksa kembali.';
                            throw new Error(msg);
                        }
                        return json;
                    });
                })
                .then(function (data) {
                    // Kosongkan input setelah hasil tampil demi privasi layar
                    if (input) {
                        input.value = '';
                        syncNik();
                    }
                    renderResult(data);
                })
                .catch(function (err) {
                    if (mount) mount.innerHTML = '';
                    showError(err && err.message ? err.message : 'Koneksi terputus. Periksa jaringan internet Anda lalu coba kembali.');
                })
                .finally(function () {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.querySelector('span').textContent = 'Periksa Status';
                    }
                });
            });
        }
    })();
</script>
@endpush
