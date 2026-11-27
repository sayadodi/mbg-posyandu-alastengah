<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Penerima MBG</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; margin: 16px; }
        .header-table { width: 100%; border-collapse: collapse; border-bottom: 2px solid #14533c; margin-bottom: 14px; }
        .header-table td { border: 0; padding: 0 0 8px 0; vertical-align: middle; }
        .header-logo { width: 46px; }
        .header-text { text-align: center; padding-right: 46px; }
        .header-sub { font-size: 10px; font-weight: bold; color: #14533c; letter-spacing: 0.6px; text-transform: uppercase; margin: 0 0 2px 0; }
        .header-text h1 { font-size: 14px; margin: 0 0 4px 0; text-transform: uppercase; color: #0f172a; }
        .header-text p { margin: 0; font-size: 9.5px; color: #475569; }
        .section-title { font-size: 12px; font-weight: bold; margin: 14px 0 6px 0; color: #0f172a; }
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.data-table th, table.data-table td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
        table.data-table th { background-color: #e2e8f0; font-weight: bold; text-align: center; }
        .text-center { text-align: center; }
        .summary { font-weight: bold; margin-bottom: 12px; font-size: 10px; }
        .footer { margin-top: 24px; width: 100%; }
        .signature { float: right; width: 220px; text-align: center; }
        .signature-space { height: 55px; }
        .page-break { page-break-after: always; }
    </style>
</head>
<body>
    @php
        $logoPngPath = public_path('assets/brand/logo-emblem.png');
        $logoDataUri = is_file($logoPngPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPngPath))
            : null;
    @endphp
    <table class="header-table">
        <tr>
            <td class="header-logo">
                @if ($logoDataUri)
                    <img src="{{ $logoDataUri }}" width="48" height="48" alt="Logo Posyandu Desa Alastengah">
                @endif
            </td>
            <td class="header-text">
                <div class="header-sub">Posyandu Desa Alastengah</div>
                <h1>Laporan Data Penerima Makanan Bergizi Gratis (MBG)</h1>
                <p>Wilayah: {{ $dusunNama }} &bull; Dicetak pada: {{ $tanggalCetak }} &bull; Total Keseluruhan: {{ $grandTotal }} Penerima</p>
            </td>
        </tr>
    </table>

    @foreach ($sections as $section)
        @php
            $kat = $section['kategori'];
            $kolomList = $section['kolomList'];
            $rows = $section['rows'];
        @endphp

        <div class="section-title">Kategori: {{ $kat->nama }} ({{ $rows->count() }} orang)</div>

        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 28px;">No</th>
                    <th style="width: 115px;">NIK / NISN</th>
                    <th>Nama Penerima</th>
                    <th style="width: 85px;">Dusun</th>
                    <th style="width: 75px;">Tgl Lahir</th>
                    <th style="width: 30px;">JK</th>
                    @if ($kat->kode === 'bumil')
                        <th style="width: 70px;">HPHT</th>
                    @endif
                    <th style="width: 45px;">LILA</th>
                    @foreach ($kolomList as $kolom)
                        <th>{{ $kolom->nama_kolom }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $idx => $item)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $item->nik }}</td>
                        <td>{{ $item->nama }}</td>
                        <td>{{ $item->dusun?->nama }}</td>
                        <td class="text-center">{{ $item->tanggal_lahir?->format('d/m/Y') }}</td>
                        <td class="text-center">{{ $item->jenis_kelamin }}</td>
                        @if ($kat->kode === 'bumil')
                            <td class="text-center">{{ $item->hpht?->format('d/m/Y') ?? '-' }}</td>
                        @endif
                        <td class="text-center">{{ $item->lila ?? '-' }}</td>
                        @foreach ($kolomList as $kolom)
                            <td class="text-center">{{ $item->nilaiUntukKolom($kolom->id) ?? '-' }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ ($kat->kode === 'bumil' ? 8 : 7) + $kolomList->count() }}" class="text-center">Tidak ada data penerima.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endforeach

    <div class="footer">
        <div class="signature">
            <div>Mengetahui,</div>
            <div>Petugas Posyandu Desa Alastengah</div>
            <div class="signature-space"></div>
            <div><strong>( _______________________ )</strong></div>
        </div>
    </div>
</body>
</html>

