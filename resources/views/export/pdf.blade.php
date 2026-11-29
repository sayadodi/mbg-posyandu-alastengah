<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Penerima MBG — {{ $dusunNama }}</title>
    <style>
        @page { margin: 14mm 12mm 14mm 12mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #000000; background: #ffffff; margin: 0; }
        .header-table { width: 100%; border-collapse: collapse; border-bottom: 2px solid #000000; margin-bottom: 10px; }
        .header-table td { border: 0; padding: 0 0 8px 0; vertical-align: middle; }
        .header-logo { width: 50px; }
        .header-text { text-align: center; padding-right: 50px; }
        .header-sub { font-size: 9.5px; font-weight: bold; color: #000000; letter-spacing: 0.7px; text-transform: uppercase; margin: 0 0 2px 0; }
        .header-text h1 { font-size: 13px; margin: 0 0 3px 0; text-transform: uppercase; color: #000000; }
        .header-text p { margin: 0; font-size: 8.5px; color: #222222; }
        .summary-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .summary-table td { border: 1px solid #000000; background-color: #ffffff; padding: 5px 8px; text-align: center; }
        .summary-label { font-size: 7.5px; color: #222222; text-transform: uppercase; letter-spacing: 0.3px; }
        .summary-value { font-size: 11px; font-weight: bold; color: #000000; margin-top: 2px; }
        .section-title { font-size: 9.5px; font-weight: bold; margin: 12px 0 4px 0; color: #000000; padding: 3px 6px; border-left: 3px solid #000000; border-bottom: 1px solid #000000; background-color: #ffffff; }
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; table-layout: fixed; }
        table.data-table thead { display: table-header-group; }
        table.data-table tr { page-break-inside: avoid; }
        table.data-table th, table.data-table td { border: 1px solid #333333; padding: 4px 5px; text-align: left; word-wrap: break-word; overflow-wrap: break-word; vertical-align: top; color: #000000; }
        table.data-table th { background-color: #f0f0f0; color: #000000; font-weight: bold; text-align: center; font-size: 8px; border-bottom: 1.5px solid #000000; }
        .text-center { text-align: center; }
        .mono { font-size: 8px; letter-spacing: 0.25px; }
        .footer { margin-top: 18px; width: 100%; page-break-inside: avoid; }
        .signature { float: right; width: 220px; text-align: center; font-size: 9px; color: #000000; }
        .signature-space { height: 50px; }
    </style>
</head>
<body>
    @php
        $logoPngPath = public_path('assets/brand/logo-emblem.png');
        $logoDataUri = null;
        if (is_file($logoPngPath)) {
            $rawPng = null;
            if (function_exists('imagecreatefrompng') && function_exists('imagefilter')) {
                $im = @imagecreatefrompng($logoPngPath);
                if ($im !== false) {
                    imagealphablending($im, false);
                    imagesavealpha($im, true);
                    @imagefilter($im, IMG_FILTER_GRAYSCALE);
                    ob_start();
                    imagepng($im);
                    $rawPng = ob_get_clean();
                    imagedestroy($im);
                }
            }
            $logoDataUri = 'data:image/png;base64,' . base64_encode($rawPng ?: file_get_contents($logoPngPath));
        }
    @endphp

    <table class="header-table">
        <tr>
            <td class="header-logo">
                @if ($logoDataUri)
                    <img src="{{ $logoDataUri }}" width="46" height="46" alt="Logo Posyandu Desa Alastengah">
                @endif
            </td>
            <td class="header-text">
                <div class="header-sub">Posyandu Desa Alastengah</div>
                <h1>Daftar Penerima Manfaat Program Makan Bergizi Gratis (MBG)</h1>
                <p>Wilayah Posyandu / Dusun: <strong>{{ $dusunNama }}</strong> &bull; Dicetak: {{ $tanggalCetak }} WIB &bull; Total: <strong>{{ number_format($grandTotal) }} Penerima</strong></p>
            </td>
        </tr>
    </table>

    <table class="summary-table">
        <tr>
            @foreach ($sections as $sec)
                <td>
                    <div class="summary-label">{{ $sec['kategori']->nama }}</div>
                    <div class="summary-value">{{ number_format($sec['rows']->count()) }}</div>
                </td>
            @endforeach
            <td>
                <div class="summary-label">Total Keseluruhan</div>
                <div class="summary-value">{{ number_format($grandTotal) }}</div>
            </td>
        </tr>
    </table>

    @foreach ($sections as $section)
        @php
            $kat = $section['kategori'];
            $subLabel = $section['subKategoriLabel'];
            $rows = $section['rows'];
        @endphp

        <div class="section-title">
            {{ $kat->nama }} &mdash; {{ $subLabel }} ({{ number_format($rows->count()) }} orang)
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 4%;">No</th>
                    <th style="width: {{ $kat->kode === 'busui' ? '18%' : ($kat->kode === 'bumil' ? '28%' : '19%') }};">Nama Lengkap</th>
                    <th style="width: 9%;">Tanggal Lahir</th>
                    <th style="width: 4%;">JK</th>
                    <th style="width: {{ $kat->kode === 'busui' ? '14%' : '16%' }};">NIK</th>
                    <th style="width: {{ $kat->kode === 'busui' ? '12%' : '14%' }};">Sub-Kategori</th>
                    @if ($kat->kode === 'bumil')
                        <th style="width: 11%;">Kategori</th>
                        <th style="width: 14%;">HPHT</th>
                    @elseif ($kat->kode === 'busui')
                        <th style="width: 16%;">Nama Anak</th>
                        <th style="width: 14%;">NIK Anak</th>
                        <th style="width: 9%;">Tgl Lahir Anak</th>
                    @else
                        <th style="width: 18%;">Nama Ibu</th>
                        <th style="width: 16%;">NIK Ibu</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $idx => $item)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td><strong>{{ $item['nama_lengkap'] }}</strong></td>
                        <td class="text-center">{{ $item['tanggal_lahir'] }}</td>
                        <td class="text-center">{{ $item['gender'] }}</td>
                        <td class="text-center mono">{{ $item['identity_code'] }}</td>
                        <td class="text-center">{{ $item['sub_kategori'] }}</td>
                        @if ($kat->kode === 'bumil')
                            <td class="text-center">{{ $item['kategori'] }}</td>
                            <td class="text-center">{{ $item['hpht'] }}</td>
                        @elseif ($kat->kode === 'busui')
                            <td>{{ $item['nama_anak'] }}</td>
                            <td class="text-center mono">{{ $item['nik_anak'] }}</td>
                            <td class="text-center">{{ $item['tanggal_lahir_anak'] }}</td>
                        @else
                            <td>{{ $item['nama_ibu'] }}</td>
                            <td class="text-center mono">{{ $item['nik_ibu'] }}</td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $kat->kode === 'busui' ? 9 : 8 }}" class="text-center" style="padding: 8px;">
                            Tidak ada data penerima pada kategori ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endforeach

    @php
        $penandatanganWilayah = \Illuminate\Support\Str::startsWith(mb_strtolower(trim($dusunNama)), ['posyandu ', 'dusun '])
            ? trim($dusunNama)
            : 'Posyandu Dusun ' . trim($dusunNama);
    @endphp
    <div class="footer">
        <div class="signature">
            <div>Desa Alastengah, {{ now()->locale('id')->translatedFormat('d F Y') }}</div>
            <div>Mengetahui, Petugas {{ $penandatanganWilayah }}</div>
            <div class="signature-space"></div>
            <div><strong>( _____________________________ )</strong></div>
        </div>
    </div>
</body>
</html>
