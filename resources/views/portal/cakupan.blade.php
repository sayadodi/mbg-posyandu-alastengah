@extends('portal.layout')

@section('title', 'Data Cakupan · Posyandu Desa Alastengah')

@section('content')
    @php
        $catImages = [
            'bumil' => asset('assets/illustrations/cat-ibu-hamil.webp'),
            'busui' => asset('assets/illustrations/cat-ibu-menyusui.webp'),
            'batita' => asset('assets/illustrations/cat-batita.webp'),
            'balita' => asset('assets/illustrations/cat-balita.webp'),
        ];
    @endphp

    <section class="portal-hero">
        <div class="portal-container">
            <div class="section-header" style="margin-bottom: 32px;">
                <div>
                    <div class="eyebrow">
                        <span class="eyebrow-dot" aria-hidden="true"></span>
                        TRANSPARANSI AGREGAT &middot; TANPA DATA PRIBADI
                    </div>
                    <h1 class="hero-heading" style="margin-bottom: 8px;">
                        Cakupan Data <em>Desa Alastengah</em>
                    </h1>
                    <p class="section-sub">
                        Total <strong class="tabular">{{ number_format($totalPenerima) }}</strong> penerima aktif tersebar di
                        <strong class="tabular">{{ $totalDusun }}</strong> Posyandu / Dusun &middot; Pembaruan terakhir: <strong>{{ $lastUpdatedLabel }}</strong>
                    </p>
                </div>
                <a href="{{ route('portal.index') }}" class="portal-btn-outline">
                    &larr; Kembali ke Beranda
                </a>
            </div>

            {{-- 4 Kartu Statistik Kategori dengan Ilustrasi & Alur Tahapan --}}
            <div class="category-grid category-timeline">
                @foreach ($kategoriStats as $idx => $kat)
                    @php
                        $pct = $totalPenerima > 0 ? round(($kat->penerima_count / $totalPenerima) * 100, 1) : 0;
                        $stepNum = str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);
                    @endphp
                    <div class="category-card" data-cat="{{ $kat->kode }}">
                        <span class="category-step-pill">Tahap {{ $stepNum }}</span>
                        <img src="{{ $catImages[$kat->kode] ?? $catImages['balita'] }}"
                             alt="Ilustrasi kategori {{ $kat->nama }}"
                             width="96"
                             height="96"
                             class="category-img">
                        <h2 class="category-name">{{ $kat->nama }}</h2>
                        <div class="category-count tabular" data-count-target="{{ $kat->penerima_count }}">{{ number_format($kat->penerima_count) }}</div>
                        <div class="category-meta">
                            @switch($kat->kode)
                                @case('bumil') Masa kehamilan @break
                                @case('busui') Ibu &amp; anak &le; 24 bln @break
                                @case('batita') Bawah tiga tahun @break
                                @default Usia 6–59 bulan
                            @endswitch
                        </div>
                        <div class="category-share-wrap">
                            <div class="category-share-bar">
                                <span class="category-share-fill cat-bg-{{ $kat->kode }}" style="width: {{ $pct }}%;"></span>
                            </div>
                            <span class="category-share-label tabular">{{ $pct }}% dari total</span>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Grafik Bar Proporsi Komposisi Sasaran --}}
            @if ($totalPenerima > 0)
                <div class="proporsi-card">
                    <div class="proporsi-head">
                        <h3>Komposisi Sasaran Desa Alastengah</h3>
                        <span class="category-meta tabular">Total {{ number_format($totalPenerima) }} penerima aktif</span>
                    </div>
                    <div class="proporsi-bar" role="img" aria-label="Proporsi penerima berdasarkan kategori sasaran">
                        @foreach ($kategoriStats as $kat)
                            @php
                                $segPct = round(($kat->penerima_count / $totalPenerima) * 100, 2);
                            @endphp
                            @if ($segPct > 0)
                                <div class="proporsi-seg cat-bg-{{ $kat->kode }}"
                                     style="width: {{ $segPct }}%;"
                                     title="{{ $kat->nama }}: {{ number_format($kat->penerima_count) }} ({{ round($segPct, 1) }}%)"></div>
                            @endif
                        @endforeach
                    </div>
                    <div class="proporsi-legend">
                        @foreach ($kategoriStats as $kat)
                            @php
                                $legPct = round(($kat->penerima_count / $totalPenerima) * 100, 1);
                            @endphp
                            <div class="proporsi-legend-item">
                                <span class="proporsi-dot cat-bg-{{ $kat->kode }}"></span>
                                <div>
                                    <div class="proporsi-legend-name">{{ $kat->nama }}</div>
                                    <div class="proporsi-legend-val tabular">{{ number_format($kat->penerima_count) }} ({{ $legPct }}%)</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Tabel Rekap per Posyandu / Dusun --}}
            <div class="cakupan-card">
                <div class="cakupan-card-head">
                    <div>
                        <h3>Sebaran per Posyandu / Dusun</h3>
                        <span class="category-meta">Diperbarui {{ $lastUpdatedLabel }}</span>
                    </div>
                    @if ($dusunStats->isNotEmpty())
                        <div class="cakupan-search-wrap">
                            <svg class="cakupan-search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                            <input type="search"
                                   id="cakupan-dusun-search"
                                   class="cakupan-search-input"
                                   placeholder="Cari Posyandu / Dusun..."
                                   autocomplete="off">
                        </div>
                    @endif
                </div>
                <div class="table-scroll">
                    <table class="cakupan-table">
                        <thead>
                            <tr>
                                <th>Posyandu / Dusun</th>
                                <th class="num">Ibu Hamil</th>
                                <th class="num">Ibu Menyusui</th>
                                <th class="num">Batita</th>
                                <th class="num">Balita</th>
                                <th>Proporsi</th>
                                <th class="num">Total</th>
                            </tr>
                        </thead>
                        <tbody id="cakupan-dusun-tbody">
                            @forelse ($dusunStats as $dusun)
                                @php
                                    $dTotal = max(0, (int) $dusun->penerima_count);
                                    $pBumil = $dTotal > 0 ? round(($dusun->bumil_count / $dTotal) * 100, 1) : 0;
                                    $pBusui = $dTotal > 0 ? round(($dusun->busui_count / $dTotal) * 100, 1) : 0;
                                    $pBatita = $dTotal > 0 ? round(($dusun->batita_count / $dTotal) * 100, 1) : 0;
                                    $pBalita = $dTotal > 0 ? round(($dusun->balita_count / $dTotal) * 100, 1) : 0;
                                @endphp
                                <tr data-dusun-row="{{ mb_strtolower($dusun->nama) }}">
                                    <td><strong>{{ $dusun->nama }}</strong></td>
                                    <td class="num">{{ number_format($dusun->bumil_count) }}</td>
                                    <td class="num">{{ number_format($dusun->busui_count) }}</td>
                                    <td class="num">{{ number_format($dusun->batita_count) }}</td>
                                    <td class="num">{{ number_format($dusun->balita_count) }}</td>
                                    <td>
                                        @if ($dTotal > 0)
                                            <div class="mini-proporsi-bar" title="Bumil {{ $pBumil }}% · Busui {{ $pBusui }}% · Batita {{ $pBatita }}% · Balita {{ $pBalita }}%">
                                                @if ($pBumil > 0)
                                                    <span class="proporsi-seg cat-bg-bumil" style="width: {{ $pBumil }}%;"></span>
                                                @endif
                                                @if ($pBusui > 0)
                                                    <span class="proporsi-seg cat-bg-busui" style="width: {{ $pBusui }}%;"></span>
                                                @endif
                                                @if ($pBatita > 0)
                                                    <span class="proporsi-seg cat-bg-batita" style="width: {{ $pBatita }}%;"></span>
                                                @endif
                                                @if ($pBalita > 0)
                                                    <span class="proporsi-seg cat-bg-balita" style="width: {{ $pBalita }}%;"></span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="category-meta">-</span>
                                        @endif
                                    </td>
                                    <td class="num"><strong>{{ number_format($dusun->penerima_count) }}</strong></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" style="text-align:center;color:var(--color-text-secondary);">Belum ada data wilayah Posyandu.</td>
                                </tr>
                            @endforelse
                            <tr id="cakupan-empty-search" style="display:none;">
                                <td colspan="7" style="text-align:center;color:var(--color-text-secondary);">Wilayah Posyandu / Dusun tidak ditemukan.</td>
                            </tr>
                        </tbody>
                        @if ($dusunStats->isNotEmpty())
                            <tfoot>
                                <tr>
                                    <td>Total Desa Alastengah</td>
                                    <td class="num">{{ number_format($dusunStats->sum('bumil_count')) }}</td>
                                    <td class="num">{{ number_format($dusunStats->sum('busui_count')) }}</td>
                                    <td class="num">{{ number_format($dusunStats->sum('batita_count')) }}</td>
                                    <td class="num">{{ number_format($dusunStats->sum('balita_count')) }}</td>
                                    <td></td>
                                    <td class="num">{{ number_format($totalPenerima) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    (function () {
        var searchInput = document.getElementById('cakupan-dusun-search');
        var rows = document.querySelectorAll('#cakupan-dusun-tbody tr[data-dusun-row]');
        var emptyRow = document.getElementById('cakupan-empty-search');

        if (searchInput && rows.length) {
            searchInput.addEventListener('input', function () {
                var q = (this.value || '').trim().toLowerCase();
                var visible = 0;
                rows.forEach(function (tr) {
                    var name = tr.getAttribute('data-dusun-row') || '';
                    var match = !q || name.indexOf(q) !== -1;
                    tr.style.display = match ? '' : 'none';
                    if (match) visible++;
                });
                if (emptyRow) {
                    emptyRow.style.display = visible === 0 ? '' : 'none';
                }
            });
        }

        // Animasi count-up halus angka kategori
        var countEls = document.querySelectorAll('[data-count-target]');
        var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (countEls.length && !reduceMotion) {
            countEls.forEach(function (el) {
                var target = parseInt(el.getAttribute('data-count-target') || '0', 10);
                if (!target || target <= 0) return;
                var startTime = null;
                var duration = 520;
                var step = function (ts) {
                    if (!startTime) startTime = ts;
                    var p = Math.min(1, (ts - startTime) / duration);
                    var eased = 1 - Math.pow(1 - p, 3);
                    el.textContent = Math.round(target * eased).toLocaleString('en-US');
                    if (p < 1) window.requestAnimationFrame(step);
                    else el.textContent = target.toLocaleString('en-US');
                };
                window.requestAnimationFrame(step);
            });
        }
    })();
</script>
@endpush
