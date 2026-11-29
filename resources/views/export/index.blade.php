@extends('layouts.app')

@section('title', 'Export Laporan')

@section('content')
    @php
        $user = auth()->user();
        $isSuperAdmin = $user?->isSuperAdmin() ?? false;
        $petugasDusunNama = trim((string) ($user?->dusun?->nama ?? ''));
        $petugasDusunLabel = \Illuminate\Support\Str::startsWith(mb_strtolower($petugasDusunNama), ['dusun ', 'posyandu '])
            ? $petugasDusunNama
            : 'Dusun ' . $petugasDusunNama;
    @endphp

    <div class="d-flex flex-wrap flex-stack mb-6 gap-3">
        <div class="d-flex flex-column">
            <h1 class="fw-bold fs-2 mb-1">Export Laporan MBG</h1>
            <span class="text-muted fw-semibold fs-7">
                Unduh laporan penerima dalam format Excel (.xlsx) atau PDF siap cetak
                @unless ($isSuperAdmin)
                    — <strong class="text-gray-800">{{ $petugasDusunLabel }}</strong>
                @endunless
            </span>
        </div>
    </div>

    @include('partials.alerts')

    <div class="card card-flush" style="max-width: 900px;">
        <div class="card-header pt-5">
            <h3 class="card-title fw-bold">Filter Laporan</h3>
            <div class="card-toolbar">
                <span class="badge badge-light-primary fw-semibold">{{ $totalFiltered }} data terpilih</span>
            </div>
        </div>

        <form method="GET" action="{{ route('export.index') }}">
            <div class="card-body pt-3 d-flex flex-column gap-6">
                <div class="row g-4">
                    <div class="col-12 col-sm-4">
                        <label class="form-label fw-semibold required">Dusun</label>
                        @if ($isSuperAdmin)
                            <select name="dusun_id" class="form-select" onchange="this.form.requestSubmit()" required>
                                @forelse ($dusunList as $dusun)
                                    <option value="{{ $dusun->id }}" @selected($selectedDusunId == $dusun->id)>
                                        {{ $dusun->nama }}
                                    </option>
                                @empty
                                    <option value="">Belum ada dusun</option>
                                @endforelse
                            </select>
                        @else
                            <input type="text" class="form-control bg-light" value="{{ $user?->dusun?->nama }}" disabled>
                        @endif
                    </div>

                    <div class="col-12 col-sm-4">
                        <label class="form-label fw-semibold">Kategori</label>
                        <select name="kategori_id" class="form-select" onchange="this.form.requestSubmit()">
                            <option value="">Semua Kategori (Multi-Sheet)</option>
                            @foreach ($kategoriList as $kat)
                                <option value="{{ $kat->id }}" @selected(request('kategori_id') == $kat->id)>
                                    {{ $kat->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12 col-sm-4">
                        <label class="form-label fw-semibold">Jenis Kelamin</label>
                        <select name="jenis_kelamin" class="form-select" onchange="this.form.requestSubmit()">
                            <option value="">Semua</option>
                            <option value="L" @selected(request('jenis_kelamin') === 'L')>Laki-laki (L)</option>
                            <option value="P" @selected(request('jenis_kelamin') === 'P')>Perempuan (P)</option>
                        </select>
                    </div>
                </div>

                @if ($selectedDusunId && $totalFiltered > 0)
                    @if (($validationSummary['danger'] ?? 0) > 0)
                        <div class="rounded border border-danger bg-light-danger p-4 fs-7 text-gray-800 d-flex flex-column gap-2">
                            <div class="fw-bold text-danger d-flex align-items-center gap-2">
                                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                                <span>{{ $validationSummary['danger'] }} data berstatus Merah (di luar aturan template Excel / NIK belum sesuai)</span>
                            </div>
                            <div class="fw-semibold text-gray-700">
                                Anda tetap dapat mengunduh laporan sekarang, atau periksa terlebih dahulu agar 100% lolos validasi Excel:
                            </div>
                            <div class="d-flex flex-wrap gap-2 mt-1">
                                @foreach ($validationSummary['danger_by_category'] as $catErr)
                                    <a href="{{ route('penerima.index', array_filter(['kategori' => $catErr['kode'], 'dusun_id' => $isSuperAdmin ? $selectedDusunId : null, 'status_validasi' => 'merah'])) }}"
                                       class="btn btn-sm btn-danger py-1 px-3 fs-8">
                                        Cek {{ $catErr['nama'] }} ({{ $catErr['count'] }})
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @elseif (($validationSummary['warning'] ?? 0) > 0)
                        <div class="rounded border border-warning bg-light-warning p-4 fs-7 text-gray-800 d-flex align-items-center gap-2">
                            <i class="bi bi-info-circle-fill text-warning fs-5"></i>
                            <span class="fw-semibold">
                                Semua data lolos aturan utama template Excel. Terdapat <strong>{{ $validationSummary['warning'] }}</strong> data berstatus Kuning (data ibu/anak kosong atau Batita &ge; 3 thn siap pindah ke Balita).
                            </span>
                        </div>
                    @else
                        <div class="rounded border border-success bg-light-success p-4 fs-7 text-gray-800 d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill text-success fs-5"></i>
                            <span class="fw-semibold">
                                Semua <strong>{{ $totalFiltered }}</strong> data pada filter ini berstatus Hijau (lengkap &amp; sesuai aturan template Excel).
                            </span>
                        </div>
                    @endif
                @endif

                <div class="bg-light-primary rounded p-5 fs-7 text-gray-700">
                    <div class="fw-bold text-gray-900 mb-2">Info Format Export:</div>
                    <p class="mb-1">
                        <strong>Excel Utama (Format Template Posyandu)</strong>: Format standar nasional (<code>template-04</code>)
                        dengan sheet <code>template</code> &amp; <code>subcategory</code> untuk dusun terpilih.
                    </p>
                    <p class="mb-1">
                        <strong>Excel Format Laporan Posyandu</strong>: Format multi-sheet (Master, Bumil, Busui, Batita, Balita) beserta seluruh kolom dinamis untuk dusun terpilih.
                    </p>
                    <p class="mb-0">
                        <strong>PDF (.pdf)</strong>: Dokumen A4 Landscape siap cetak mengikuti struktur data <strong>Template Excel Utama</strong> (<code>template-04</code>)
                        lengkap dengan kop resmi, Sub-Kategori (<code>POS - ...</code>), HPHT / data Anak Pendamping / data Ibu, dan tanda tangan petugas.
                    </p>
                </div>
            </div>

            <div class="card-footer d-flex flex-wrap align-items-center gap-3 p-5">
                @php
                    $exportParams = array_filter([
                        'dusun_id' => $selectedDusunId,
                        'kategori_id' => request('kategori_id'),
                        'jenis_kelamin' => request('jenis_kelamin'),
                    ]);
                @endphp
                @if ($selectedDusunId)
                    <a href="{{ route('export.excel', $exportParams) }}"
                       data-no-partial
                       class="btn btn-primary">
                        <i class="bi bi-file-earmark-excel fs-3 me-1"></i>
                        Download Excel Utama (.xlsx)
                    </a>
                    <a href="{{ route('export.excel', array_merge($exportParams, ['format' => 'laporan'])) }}"
                       data-no-partial
                       class="btn btn-light-primary">
                        <i class="bi bi-table fs-3 me-1"></i>
                        Excel Format Laporan (.xlsx)
                    </a>
                    <a href="{{ route('export.pdf', $exportParams) }}"
                       data-no-partial
                       class="btn btn-outline-primary">
                        <i class="bi bi-file-earmark-pdf fs-3 me-1"></i>
                        Download PDF (.pdf)
                    </a>
                @else
                    <span class="text-muted fw-semibold fs-7">Belum ada dusun yang tersedia untuk diexport.</span>
                @endif
            </div>
        </form>
    </div>
@endsection
