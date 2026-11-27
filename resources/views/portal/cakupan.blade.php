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

            {{-- 4 Kartu Statistik Kategori dengan Ilustrasi --}}
            <div class="category-grid">
                @foreach ($kategoriStats as $kat)
                    <div class="category-card">
                        <img src="{{ $catImages[$kat->kode] ?? $catImages['balita'] }}"
                             alt="Ilustrasi kategori {{ $kat->nama }}"
                             width="96"
                             height="96"
                             class="category-img">
                        <h2 class="category-name">{{ $kat->nama }}</h2>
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

            {{-- Tabel Rekap per Posyandu / Dusun --}}
            <div class="cakupan-card">
                <div class="cakupan-card-head">
                    <h3>Sebaran per Posyandu / Dusun</h3>
                    <span class="category-meta">Diperbarui {{ $lastUpdatedLabel }}</span>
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
                                <th class="num">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($dusunStats as $dusun)
                                <tr>
                                    <td><strong>{{ $dusun->nama }}</strong></td>
                                    <td class="num">{{ number_format($dusun->bumil_count) }}</td>
                                    <td class="num">{{ number_format($dusun->busui_count) }}</td>
                                    <td class="num">{{ number_format($dusun->batita_count) }}</td>
                                    <td class="num">{{ number_format($dusun->balita_count) }}</td>
                                    <td class="num"><strong>{{ number_format($dusun->penerima_count) }}</strong></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="text-align:center;color:var(--color-text-secondary);">Belum ada data wilayah Posyandu.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($dusunStats->isNotEmpty())
                            <tfoot>
                                <tr>
                                    <td>Total Desa Alastengah</td>
                                    <td class="num">{{ number_format($dusunStats->sum('bumil_count')) }}</td>
                                    <td class="num">{{ number_format($dusunStats->sum('busui_count')) }}</td>
                                    <td class="num">{{ number_format($dusunStats->sum('batita_count')) }}</td>
                                    <td class="num">{{ number_format($dusunStats->sum('balita_count')) }}</td>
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
