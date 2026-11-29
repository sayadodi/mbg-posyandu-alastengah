@extends('layouts.app')

@section('title', 'Data ' . $kategori->nama)

@section('content')
    @php
        $user = auth()->user();
        $isSuperAdmin = $user?->isSuperAdmin() ?? false;
        $petugasDusunNama = trim((string) ($user?->dusun?->nama ?? ''));
        $petugasDusunLabel = \Illuminate\Support\Str::startsWith(mb_strtolower($petugasDusunNama), ['dusun ', 'posyandu '])
            ? $petugasDusunNama
            : 'Dusun ' . $petugasDusunNama;
        $femaleOnly = in_array($kategori->kode, ['bumil', 'busui'], true);
        $isBumil = $kategori->kode === 'bumil';
        $hasChildCompanion = $kategori->kode === 'busui';
        $hasMotherCompanion = in_array($kategori->kode, ['batita', 'balita'], true);
        $todayDateAttr = now()->format('Y-m-d');
        $companionColCount = (($hasChildCompanion || $hasMotherCompanion) ? 1 : 0) + ($isBumil ? 2 : 1);
        $moveTarget = [
            'bumil' => ['kode' => 'busui', 'label' => 'Ibu Menyusui'],
            'busui' => ['kode' => 'batita', 'label' => 'Batita (Lanjut Anak)'],
            'batita' => ['kode' => 'balita', 'label' => 'Balita'],
        ][$kategori->kode] ?? null;
    @endphp

    <div class="d-flex flex-wrap flex-stack mb-6 gap-3">
        <div class="d-flex flex-column">
            <h1 class="fw-bold fs-2 mb-1">Data {{ $kategori->nama }}</h1>
            <span class="text-muted fw-semibold fs-7">
                {{ $kategori->keterangan ?? 'Pengelolaan data penerima MBG kategori ' . $kategori->nama }}
                @unless ($isSuperAdmin)
                    &bull; <strong class="text-gray-800">{{ $petugasDusunLabel }}</strong>
                @endunless
            </span>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="btn btn-light" onclick="openModal('modal-import')">
                <i class="bi bi-file-earmark-arrow-up fs-3 me-1"></i>
                Import Excel
            </button>

            <button type="button" class="btn btn-primary" onclick="openModal('modal-tambah')">
                <i class="bi bi-plus-lg fs-3 me-1"></i>
                Tambah Data
            </button>
        </div>
    </div>

    @include('partials.alerts')

    <div class="card card-flush">
        <div class="card-header pt-5 pb-4">
            <form id="penerima-filter-form" method="GET" action="{{ route('penerima.index', ['kategori' => $kategori->kode]) }}" class="d-flex flex-wrap align-items-center gap-3 w-100">
                <input type="search"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="Cari nama, NIK, atau ibu/anak..."
                       class="form-control w-auto" style="min-width: 220px;">

                @if ($isSuperAdmin)
                    <select name="dusun_id" class="form-select w-auto">
                        <option value="">Semua Dusun</option>
                        @foreach ($dusunList as $dusun)
                            <option value="{{ $dusun->id }}" @selected(request('dusun_id') == $dusun->id)>
                                {{ $dusun->nama }}
                            </option>
                        @endforeach
                    </select>
                @endif

                @unless ($femaleOnly)
                    <select name="jenis_kelamin" class="form-select w-auto">
                        <option value="">Semua JK</option>
                        <option value="L" @selected(request('jenis_kelamin') === 'L')>Laki-laki (L)</option>
                        <option value="P" @selected(request('jenis_kelamin') === 'P')>Perempuan (P)</option>
                    </select>
                @endunless

                <select name="status_validasi" class="form-select w-auto">
                    <option value="">Semua Status</option>
                    <option value="merah" @selected(request('status_validasi') === 'merah')>Merah (Error Aturan Template)</option>
                    <option value="kuning" @selected(request('status_validasi') === 'kuning')>Kuning (Data Kosong / Perlu Pindah)</option>
                    <option value="bermasalah" @selected(request('status_validasi') === 'bermasalah')>Semua Bermasalah (Merah &amp; Kuning)</option>
                    <option value="valid" @selected(request('status_validasi') === 'valid')>Hijau (Lengkap &amp; Sesuai)</option>
                </select>

                <select name="per_page" class="form-select w-auto" title="Jumlah baris per halaman">
                    @foreach ([15, 30, 50, 100] as $pp)
                        <option value="{{ $pp }}" @selected(($perPage ?? 15) === $pp)>{{ $pp }} / hal</option>
                    @endforeach
                </select>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search fs-4 me-1"></i>
                    Cari
                </button>

                @if (request()->hasAny(['q', 'dusun_id', 'jenis_kelamin', 'status_validasi']) || request('per_page'))
                    <a href="{{ route('penerima.index', ['kategori' => $kategori->kode]) }}" class="btn btn-light">
                        Reset
                    </a>
                @endif

                <span class="ms-auto text-muted fw-semibold fs-7">
                    Total: <strong class="text-gray-800">{{ $penerimaList->total() }}</strong> data
                </span>
            </form>

            @if ($penerimaList->total() > 0)
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 w-100 pt-3 mt-3 border-top">
                    <div class="d-flex align-items-center gap-3">
                        <label class="form-check form-check-sm form-check-custom d-flex d-md-none align-items-center gap-2 mb-0 cursor-pointer">
                            <input type="checkbox" id="check-all-mobile" class="form-check-input" onchange="toggleAllRows(this.checked)">
                            <span class="form-check-label fw-semibold fs-7 text-gray-700">Pilih Semua</span>
                        </label>
                        <button type="button"
                                id="btn-hapus-terpilih"
                                class="btn btn-sm btn-danger"
                                disabled
                                onclick="openBulkDeleteModal('selected')">
                            <i class="bi bi-trash me-1"></i>Hapus Terpilih (<span id="selected-count">0</span>)
                        </button>
                    </div>
                    <button type="button"
                            class="btn btn-sm btn-light-danger"
                            onclick="openBulkDeleteModal('all')">
                        <i class="bi bi-trash3 me-1"></i>Hapus Semua ({{ $penerimaList->total() }})
                    </button>
                </div>
            @endif
        </div>

        <div class="card-body pt-0">
            @php
                // Siapkan payload & validasi 1x saja untuk dipakai bersama oleh Tabel Desktop & Kartu Mobile
                $preparedRows = $penerimaList->getCollection()->map(function ($item) use ($kategori, $isBumil) {
                    $warnings = $item->guidelineWarnings($kategori->kode);
                    $severity = $item->validationSeverity($kategori->kode);

                    return [
                        'item' => $item,
                        'payload' => [
                            'id' => $item->id,
                            'dusun_id' => $item->dusun_id,
                            'nik' => $item->nik,
                            'nama' => $item->nama,
                            'tanggal_lahir' => $item->tanggal_lahir?->format('Y-m-d'),
                            'jenis_kelamin' => $item->jenis_kelamin,
                            'hpht' => $item->hpht?->format('Y-m-d'),
                            'lila' => $item->lila,
                            'nama_anak' => $item->nama_anak,
                            'nik_anak' => $item->nik_anak,
                            'tanggal_lahir_anak' => $item->tanggal_lahir_anak?->format('Y-m-d'),
                            'lila_anak' => $item->lila_anak,
                            'nama_ibu' => $item->nama_ibu,
                            'nik_ibu' => $item->nik_ibu,
                            'tanggal_lahir_ibu' => $item->tanggal_lahir_ibu?->format('Y-m-d'),
                            'updated_at' => $item->updated_at?->toIso8601String(),
                            'kolom' => $item->nilaiKolomMap(),
                        ],
                        'warnings' => $warnings,
                        'cardStateClass' => $severity === 'danger' ? 'is-danger' : ($severity === 'warning' ? 'is-warning' : 'is-success'),
                        'nikMismatch' => ! $item->isNikConsistentWithDob(),
                        'umurLabel' => \App\Models\Penerima::formatAgeWithMonths($item->tanggal_lahir, in_array($kategori->kode, ['batita', 'balita'], true)),
                        'umurAnakLabel' => \App\Models\Penerima::formatAgeWithMonths($item->tanggal_lahir_anak, true),
                        'hphtWeeks' => ($isBumil && $item->hpht && ! $item->hpht->isFuture())
                            ? (int) floor($item->hpht->diffInDays(now()) / 7)
                            : null,
                    ];
                });
            @endphp

            {{-- Tampilan Tabel (Desktop & Tablet >= 768px) --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table align-middle table-row-dashed fs-6 gy-4 mb-0">
                    <thead>
                        <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                            <th class="w-35px">
                                <div class="form-check form-check-sm form-check-custom">
                                    <input type="checkbox" id="check-all-desktop" class="form-check-input" onchange="toggleAllRows(this.checked)" title="Pilih semua di halaman ini">
                                </div>
                            </th>
                            <th class="w-50px">No</th>
                            <th class="min-w-125px">NIK / NISN</th>
                            <th class="min-w-150px">Nama Penerima</th>
                            <th>Dusun</th>
                            <th class="min-w-100px">Tanggal Lahir</th>
                            <th>JK</th>
                            @if ($hasChildCompanion)
                                <th class="min-w-150px">Anak Pendamping</th>
                            @elseif ($hasMotherCompanion)
                                <th class="min-w-150px">Data Ibu</th>
                            @endif
                            @if ($isBumil)
                                <th class="min-w-100px">HPHT</th>
                            @endif
                            <th>LILA</th>
                            @foreach ($kolomList as $kolom)
                                <th>{{ $kolom->nama_kolom }}</th>
                            @endforeach
                            <th class="w-120px text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-700 fw-semibold">
                        @forelse ($preparedRows as $idx => $row)
                            @php
                                $item = $row['item'];
                                $rowPayload = $row['payload'];
                                $warnings = $row['warnings'];
                                $nikMismatch = $row['nikMismatch'];
                                $umurLabel = $row['umurLabel'];
                                $umurAnakLabel = $row['umurAnakLabel'];
                                $hphtWeeks = $row['hphtWeeks'];
                            @endphp
                            <tr>
                                <td>
                                    <div class="form-check form-check-sm form-check-custom">
                                        <input type="checkbox"
                                               class="form-check-input mbg-row-check"
                                               value="{{ $item->id }}"
                                               onchange="toggleSingleRow(this.value, this.checked)">
                                    </div>
                                </td>
                                <td class="text-muted">{{ $penerimaList->firstItem() + $idx }}</td>
                                <td class="font-monospace fs-7">
                                    <div class="{{ $nikMismatch ? 'text-danger fw-bold' : '' }}">{{ $item->nik }}</div>
                                    @if (! empty($warnings))
                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                            @foreach ($warnings as $warn)
                                                <span class="badge badge-light-{{ $warn['type'] }} fs-9 fw-semibold">{{ $warn['label'] }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="text-gray-900 fw-bold">{{ $item->nama }}</td>
                                <td>{{ $item->dusun?->nama }}</td>
                                <td>
                                    @if ($item->tanggal_lahir)
                                        <div>{{ $item->tanggal_lahir->format('d/m/Y') }}</div>
                                        @if ($umurLabel)
                                            <div class="text-muted fs-8">{{ $umurLabel }}</div>
                                        @endif
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $item->jenis_kelamin === 'L' ? 'badge-light-info' : 'badge-light-primary' }} fw-semibold">
                                        {{ $item->jenis_kelamin }}
                                    </span>
                                </td>
                                @if ($hasChildCompanion)
                                    <td>
                                        @if ($item->nama_anak || $item->nik_anak)
                                            <div class="fw-bold text-gray-900">{{ $item->nama_anak ?? '-' }}</div>
                                            @if ($item->nik_anak)
                                                <div class="font-monospace text-muted fs-8">{{ $item->nik_anak }}</div>
                                            @endif
                                            @if ($item->tanggal_lahir_anak)
                                                <div class="text-muted fs-8">
                                                    Lahir: {{ $item->tanggal_lahir_anak->format('d/m/Y') }}
                                                    @if ($umurAnakLabel)
                                                        &bull; {{ $umurAnakLabel }}
                                                    @endif
                                                </div>
                                            @endif
                                            @if ($item->lila_anak)
                                                <div class="text-muted fs-8">LILA Anak: {{ $item->lila_anak }} cm</div>
                                            @endif
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                @elseif ($hasMotherCompanion)
                                    <td>
                                        @if ($item->nama_ibu || $item->nik_ibu)
                                            <div class="fw-bold text-gray-900">{{ $item->nama_ibu ?? '-' }}</div>
                                            @if ($item->nik_ibu)
                                                <div class="font-monospace text-muted fs-8">{{ $item->nik_ibu }}</div>
                                            @endif
                                            @if ($item->tanggal_lahir_ibu)
                                                <div class="text-muted fs-8">Lahir: {{ $item->tanggal_lahir_ibu->format('d/m/Y') }}</div>
                                            @endif
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                @endif
                                @if ($isBumil)
                                    <td>
                                        @if ($item->hpht)
                                            <div>{{ $item->hpht->format('d/m/Y') }}</div>
                                            @if ($hphtWeeks !== null)
                                                <div class="text-muted fs-8">~{{ $hphtWeeks }} minggu</div>
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                @endif
                                <td>{{ $item->lila ?? '-' }}</td>
                                @foreach ($kolomList as $kolom)
                                    <td>{{ $item->nilaiUntukKolom($kolom->id) ?? '-' }}</td>
                                @endforeach
                                <td class="text-end">
                                    <div class="d-inline-flex align-items-center gap-2">
                                        @if ($moveTarget)
                                            <button type="button"
                                                    class="btn btn-sm btn-icon btn-light-info btn-active-info"
                                                    title="Pindah ke {{ $moveTarget['label'] }}"
                                                    onclick='openMoveModal(@json(route("penerima.moveCategory", ["kategori" => $kategori->kode, "penerima" => $item->id])), @json($rowPayload))'>
                                                <i class="bi bi-arrow-right-circle fs-5"></i>
                                            </button>
                                        @endif
                                        <button type="button"
                                                class="btn btn-sm btn-icon btn-light btn-active-light-primary"
                                                title="Edit"
                                                onclick='openEditModal(@json($rowPayload))'>
                                            <i class="bi bi-pencil fs-5"></i>
                                        </button>
                                        <button type="button"
                                                class="btn btn-sm btn-icon btn-light-danger btn-active-danger"
                                                title="Hapus"
                                                onclick='openDeleteModal(@json(route("penerima.destroy", ["kategori" => $kategori->kode, "penerima" => $item->id])), @json($item->nama))'>
                                            <i class="bi bi-trash fs-5"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 8 + $companionColCount + $kolomList->count() }}" class="text-center py-12">
                                    <div class="d-flex flex-column align-items-center gap-3">
                                        <i class="bi {{ request()->hasAny(['q', 'dusun_id', 'jenis_kelamin', 'status_validasi']) ? 'bi-search' : 'bi-inbox' }} fs-2x text-muted"></i>
                                        <div class="text-muted fw-semibold">
                                            {{ request()->hasAny(['q', 'dusun_id', 'jenis_kelamin', 'status_validasi']) ? 'Tidak ada data ' . $kategori->nama . ' yang sesuai filter.' : 'Belum ada data ' . $kategori->nama . '.' }}
                                        </div>
                                        @if (request()->hasAny(['q', 'dusun_id', 'jenis_kelamin', 'status_validasi']))
                                            <a href="{{ route('penerima.index', ['kategori' => $kategori->kode]) }}" class="btn btn-sm btn-light-primary">
                                                Reset Filter
                                            </a>
                                        @else
                                            <button type="button" class="btn btn-sm btn-primary" onclick="openModal('modal-tambah')">
                                                <i class="bi bi-plus-lg me-1"></i>Tambah Data
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Tampilan Kartu (Mobile < 768px) --}}
            <div class="d-md-none d-flex flex-wrap align-items-center gap-3 mb-2 fs-8 fw-semibold text-muted">
                <span><span class="bullet bullet-dot bg-success me-1"></span>Lengkap</span>
                <span><span class="bullet bullet-dot bg-warning me-1"></span>Perlu lengkapi / pindah</span>
                <span><span class="bullet bullet-dot bg-danger me-1"></span>Error Aturan Template</span>
            </div>
            <div class="d-md-none d-flex flex-column gap-3 mbg-mobile-card-list">
                @forelse ($preparedRows as $idx => $row)
                    @php
                        $item = $row['item'];
                        $rowPayload = $row['payload'];
                        $warnings = $row['warnings'];
                        $cardStateClass = $row['cardStateClass'];
                        $nikMismatch = $row['nikMismatch'];
                        $umurLabel = $row['umurLabel'];
                        $umurAnakLabel = $row['umurAnakLabel'];
                    @endphp
                    <div class="mbg-mobile-card {{ $cardStateClass }}">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <div class="form-check form-check-sm form-check-custom mb-0">
                                        <input type="checkbox"
                                               class="form-check-input mbg-row-check"
                                               value="{{ $item->id }}"
                                               onchange="toggleSingleRow(this.value, this.checked)">
                                    </div>
                                    <span class="text-muted fs-8 fw-bold">#{{ $penerimaList->firstItem() + $idx }}</span>
                                    <span class="badge {{ $item->jenis_kelamin === 'L' ? 'badge-light-info' : 'badge-light-primary' }} fw-semibold fs-8">
                                        {{ $item->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}
                                    </span>
                                </div>
                                <div class="text-gray-900 fw-bold fs-5 text-break">{{ $item->nama }}</div>
                                <div class="font-monospace {{ $nikMismatch ? 'text-danger fw-bold' : 'text-muted' }} fs-7">{{ $item->nik }}</div>
                                @if (! empty($warnings))
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        @foreach ($warnings as $warn)
                                            <span class="badge badge-light-{{ $warn['type'] }} fs-9 fw-semibold">{{ $warn['label'] }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                @if ($moveTarget)
                                    <button type="button"
                                            class="btn btn-sm btn-icon btn-light-info btn-active-info"
                                            title="Pindah ke {{ $moveTarget['label'] }}"
                                            onclick='openMoveModal(@json(route("penerima.moveCategory", ["kategori" => $kategori->kode, "penerima" => $item->id])), @json($rowPayload))'>
                                        <i class="bi bi-arrow-right-circle fs-5"></i>
                                    </button>
                                @endif
                                <button type="button"
                                        class="btn btn-sm btn-icon btn-light btn-active-light-primary"
                                        title="Edit"
                                        onclick='openEditModal(@json($rowPayload))'>
                                    <i class="bi bi-pencil fs-5"></i>
                                </button>
                                <button type="button"
                                        class="btn btn-sm btn-icon btn-light-danger btn-active-danger"
                                        title="Hapus"
                                        onclick='openDeleteModal(@json(route("penerima.destroy", ["kategori" => $kategori->kode, "penerima" => $item->id])), @json($item->nama))'>
                                    <i class="bi bi-trash fs-5"></i>
                                </button>
                            </div>
                        </div>

                        <div class="separator separator-dashed my-3"></div>

                        <div class="row g-2 fs-7">
                            <div class="col-6">
                                <div class="text-muted fs-8">Dusun</div>
                                <div class="fw-semibold text-gray-800">{{ $item->dusun?->nama ?? '-' }}</div>
                            </div>
                            <div class="col-6">
                                <div class="text-muted fs-8">Tanggal Lahir</div>
                                <div class="fw-semibold text-gray-800">
                                    {{ $item->tanggal_lahir?->format('d/m/Y') ?? '-' }}
                                    @if ($umurLabel)
                                        <span class="text-muted fs-8">({{ $umurLabel }})</span>
                                    @endif
                                </div>
                            </div>
                            @if ($isBumil)
                                <div class="col-6">
                                    <div class="text-muted fs-8">HPHT</div>
                                    <div class="fw-semibold text-gray-800">{{ $item->hpht?->format('d/m/Y') ?? '-' }}</div>
                                </div>
                            @endif
                            <div class="col-6">
                                <div class="text-muted fs-8">LILA</div>
                                <div class="fw-semibold text-gray-800">{{ $item->lila ?? '-' }}</div>
                            </div>
                            @if ($hasChildCompanion)
                                <div class="col-12">
                                    <div class="text-muted fs-8">Anak Pendamping</div>
                                    <div class="fw-semibold text-gray-800">
                                        {{ $item->nama_anak ?? '-' }}
                                        @if ($item->nik_anak)
                                            <span class="font-monospace text-muted fs-8">({{ $item->nik_anak }})</span>
                                        @endif
                                        @if ($item->tanggal_lahir_anak)
                                            <span class="text-muted fs-8">
                                                &bull; {{ $item->tanggal_lahir_anak->format('d/m/Y') }}
                                                @if ($umurAnakLabel)
                                                    ({{ $umurAnakLabel }})
                                                @endif
                                            </span>
                                        @endif
                                        @if ($item->lila_anak)
                                            <span class="text-muted fs-8">&bull; LILA Anak: {{ $item->lila_anak }} cm</span>
                                        @endif
                                    </div>
                                </div>
                            @elseif ($hasMotherCompanion)
                                <div class="col-12">
                                    <div class="text-muted fs-8">Data Ibu</div>
                                    <div class="fw-semibold text-gray-800">
                                        {{ $item->nama_ibu ?? '-' }}
                                        @if ($item->nik_ibu)
                                            <span class="font-monospace text-muted fs-8">({{ $item->nik_ibu }})</span>
                                        @endif
                                        @if ($item->tanggal_lahir_ibu)
                                            <span class="text-muted fs-8">&bull; Lahir: {{ $item->tanggal_lahir_ibu->format('d/m/Y') }}</span>
                                        @endif
                                    </div>
                                </div>
                            @endif
                            @foreach ($kolomList as $kolom)
                                <div class="col-6">
                                    <div class="text-muted fs-8">{{ $kolom->nama_kolom }}</div>
                                    <div class="fw-semibold text-gray-800">{{ $item->nilaiUntukKolom($kolom->id) ?? '-' }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="text-center py-10 border rounded">
                        <div class="d-flex flex-column align-items-center gap-3">
                            <i class="bi {{ request()->hasAny(['q', 'dusun_id', 'jenis_kelamin', 'status_validasi']) ? 'bi-search' : 'bi-inbox' }} fs-2x text-muted"></i>
                            <div class="text-muted fw-semibold">
                                {{ request()->hasAny(['q', 'dusun_id', 'jenis_kelamin', 'status_validasi']) ? 'Tidak ada data ' . $kategori->nama . ' yang sesuai filter.' : 'Belum ada data ' . $kategori->nama . '.' }}
                            </div>
                            @if (request()->hasAny(['q', 'dusun_id', 'jenis_kelamin', 'status_validasi']))
                                <a href="{{ route('penerima.index', ['kategori' => $kategori->kode]) }}" class="btn btn-sm btn-light-primary">
                                    Reset Filter
                                </a>
                            @else
                                <button type="button" class="btn btn-sm btn-primary" onclick="openModal('modal-tambah')">
                                    <i class="bi bi-plus-lg me-1"></i>Tambah Data
                                </button>
                            @endif
                        </div>
                    </div>
                @endforelse
            </div>
        </div>

        @if ($penerimaList->hasPages())
            <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="text-muted fw-semibold fs-7">
                    Menampilkan {{ $penerimaList->firstItem() }}–{{ $penerimaList->lastItem() }} dari {{ $penerimaList->total() }} data
                </div>
                <div>
                    {{ $penerimaList->links('partials.pagination') }}
                </div>
            </div>
        @endif
    </div>

    {{-- Modal Tambah --}}
    <div id="modal-tambah" class="mbg-modal-backdrop" onclick="if (event.target === this) closeModal('modal-tambah')">
        <div class="card mbg-modal-dialog">
            <div class="card-header">
                <h3 class="card-title fw-bold">Tambah Data {{ $kategori->nama }}</h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeModal('modal-tambah')">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('penerima.store', ['kategori' => $kategori->kode]) }}" onsubmit="return checkPenerimaNikBeforeSubmit(event, this, 'tambah')">
                @csrf
                <div class="card-body p-6 d-flex flex-column gap-4">
                    <div>
                        <label class="form-label fw-semibold required">Dusun</label>
                        @if ($isSuperAdmin)
                            <select name="dusun_id" id="tambah-dusun-id" class="form-select" required>
                                @foreach ($dusunList as $dusun)
                                    <option value="{{ $dusun->id }}">{{ $dusun->nama }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="hidden" name="dusun_id" value="{{ $user?->dusun_id }}">
                            <input type="text" class="form-control bg-light" value="{{ $user?->dusun?->nama }}" disabled>
                        @endif
                    </div>
                    <div class="p-3 rounded bg-light-primary fs-8 text-gray-800 fw-semibold">
                        <i class="bi bi-info-circle-fill text-primary me-1"></i>
                        @if ($hasChildCompanion)
                            Kategori <strong>Ibu Menyusui</strong> khusus <strong>Perempuan (P)</strong>. Kolom utama di bawah adalah <strong>data Ibu</strong>, sedangkan data <strong>Anak Pendamping</strong> (aturan template Excel: maks. 2 tahun) diisi di bagian bawah. Jika usia anak melewati batas, data tetap bisa disimpan lalu diberi peringatan pindah ke Batita. <strong>Untuk anak kembar:</strong> daftarkan ibu 1&times; dengan Anak 1, lalu Anak 2 didaftarkan ke Batita mulai usia 6 bulan dengan menarik data ibu dari Master Ibu.
                        @elseif ($isBumil)
                            Kategori <strong>Ibu Hamil</strong> khusus <strong>Perempuan (P)</strong>. Kolom utama di bawah adalah <strong>data Ibu</strong>. Jika HPHT melebihi 11 bulan, data tetap bisa disimpan lalu diberi peringatan pindah ke Ibu Menyusui.
                        @elseif ($kategori->kode === 'batita')
                            Kategori <strong>Batita</strong> (di bawah 3 tahun; saat export Excel tetap mengikuti aturan <strong>POS - Balita 6–59 bulan</strong>). Jika usia anak sudah &ge; 3 tahun atau telat entry, data tetap bisa disimpan lalu diberi peringatan pindah kategori.
                        @else
                            Kategori <strong>Balita</strong> (aturan template Excel <strong>POS - Balita: 6–59 bulan</strong>). Data telat entry tetap bisa disimpan dan akan ditandai peringatan jika di luar rentang usia.
                        @endif
                    </div>
                    @if ($femaleOnly && $masterIbuList->isNotEmpty())
                        <div class="p-3 rounded bg-light border border-dashed">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                <label class="form-label fw-semibold fs-7 mb-0">
                                    <i class="bi bi-person-lines-fill text-primary me-1"></i>Ambil dari Master Ibu (opsional)
                                </label>
                                <button type="button" id="tambah-master-ibu-main-cancel-btn" class="btn btn-sm btn-light-danger py-1 px-2 fs-8 d-none" onclick="cancelMasterIbuMain()">
                                    <i class="bi bi-x-circle me-1"></i>Batal pakai Master
                                </button>
                            </div>
                            <select id="tambah-master-ibu-main" class="form-select form-select-sm" data-ajax-url="{{ route('master-ibu.search', ['context' => 'main']) }}" data-allow-clear="1" data-placeholder="-- Ketik nama / NIK ibu jika pernah terdaftar sebelumnya --" onchange="applyMasterIbuToMain(this)">
                                <option value="">-- Ketik nama / NIK ibu jika pernah terdaftar sebelumnya --</option>
                                @foreach ($masterIbuList as $ibu)
                                    @php
                                        $activeRec = ($masterIbuActiveMap ?? collect())->get($ibu->nik);
                                        $activeKat = $activeRec?->kategori?->nama ?? '';
                                        $activeSameDusun = ! $activeRec || $isSuperAdmin || (int) $activeRec->dusun_id === (int) ($user?->dusun_id ?? -1);
                                        $activeDusun = $activeRec ? ($activeSameDusun ? ($activeRec->dusun?->nama ?? '') : 'dusun lain') : '';
                                    @endphp
                                    <option value="{{ $ibu->id }}"
                                            data-nama="{{ $ibu->nama }}"
                                            data-nik="{{ $ibu->nik }}"
                                            data-tgl="{{ $ibu->tanggal_lahir?->format('Y-m-d') ?? '' }}"
                                            data-dusun="{{ $ibu->dusun_id }}"
                                            data-active-kategori="{{ $activeKat }}"
                                            data-active-dusun="{{ $activeDusun }}">
                                        {{ $ibu->nama }} — {{ $ibu->nik }}{{ $ibu->tanggal_lahir ? ' (' . $ibu->tanggal_lahir->format('d/m/Y') . ')' : '' }}{{ $activeKat !== '' ? ' [Aktif: ' . $activeKat . ']' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <div id="tambah-master-ibu-status-hint" class="mt-2 d-none"></div>
                            <div class="form-text fs-8">Memudahkan pendaftaran kehamilan/menyusui berikutnya tanpa mengetik ulang data ibu.</div>
                        </div>
                    @endif
                    <div>
                        <label class="form-label fw-semibold required">{{ $femaleOnly ? 'Nama Ibu' : 'Nama Anak' }}</label>
                        <input type="text" name="nama" id="tambah-nama" class="form-control" required placeholder="{{ $femaleOnly ? 'Nama lengkap ibu' : 'Nama lengkap anak' }}">
                    </div>
                    <div class="row g-4">
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold required">{{ $femaleOnly ? 'Tanggal Lahir Ibu' : 'Tanggal Lahir Anak' }}</label>
                            <input type="date" name="tanggal_lahir" id="tambah-tanggal-lahir" max="{{ $todayDateAttr }}" onchange="validatePenerimaHints('tambah')" class="form-control" required>
                            <div id="tambah-age-hint" class="fs-8 mt-1"></div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label fw-semibold required">Jenis Kelamin</label>
                            <select name="jenis_kelamin" id="tambah-jenis-kelamin" onchange="validatePenerimaHints('tambah')" class="form-select" required>
                                @unless ($femaleOnly)
                                    <option value="L">Laki-laki (L)</option>
                                @endunless
                                <option value="P" @selected($femaleOnly)>Perempuan (P)</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-semibold required mb-0">{{ $femaleOnly ? 'NIK Ibu (16 Digit)' : 'NIK Anak / NISN (16 Digit)' }}</label>
                            <span id="tambah-nik-counter" class="badge badge-light fw-semibold fs-8">0 / 16</span>
                        </div>
                        <input type="text" name="nik" id="tambah-nik" inputmode="numeric" maxlength="16" minlength="16" pattern="[0-9]{16}" oninput="handleNikInput(this, 'tambah-nik-counter'); validatePenerimaHints('tambah'); scheduleManualNikLookup('tambah', 'main')" class="form-control" required placeholder="Contoh: 3513121208210001">
                        <div id="tambah-nik-hint" class="fs-8 mt-1"></div>
                        <div id="tambah-nik-master-hint" class="fs-8 mt-1"></div>
                    </div>

                    <div class="row g-4">
                        @if ($isBumil)
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-semibold">HPHT</label>
                                <input type="date" name="hpht" id="tambah-hpht" max="{{ $todayDateAttr }}" onchange="validateHphtHint('tambah')" class="form-control">
                                <div id="tambah-hpht-hint" class="fs-8 mt-1"></div>
                            </div>
                        @endif
                        <div class="col-12 {{ $isBumil ? 'col-sm-6' : '' }}">
                            <label class="form-label fw-semibold">LILA (cm)</label>
                            <input type="number" step="0.1" min="0" name="lila" class="form-control" placeholder="Contoh: 23.5">
                        </div>
                    </div>

                    @if ($hasChildCompanion)
                        <div class="separator separator-dashed my-2"></div>
                        <div class="text-muted fw-bold text-uppercase fs-8">Anak Pendamping (Wajib untuk Ibu Menyusui)</div>
                        <div>
                            <label class="form-label fw-semibold required">Nama Anak</label>
                            <input type="text" name="nama_anak" class="form-control" required placeholder="Nama lengkap anak">
                        </div>
                        <div class="row g-4">
                            <div class="col-12 col-sm-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-semibold required mb-0">NIK Anak (16 Digit)</label>
                                    <span id="tambah-nik-anak-counter" class="badge badge-light fw-semibold fs-8">0 / 16</span>
                                </div>
                                <input type="text" name="nik_anak" id="tambah-nik-anak" inputmode="numeric" maxlength="16" minlength="16" pattern="[0-9]{16}" oninput="handleNikInput(this, 'tambah-nik-anak-counter'); validateBusuiChildHints('tambah')" class="form-control" required placeholder="16 digit NIK anak">
                                <div id="tambah-nik-anak-hint" class="fs-8 mt-1"></div>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-semibold required">Tanggal Lahir Anak</label>
                                <input type="date" name="tanggal_lahir_anak" id="tambah-tanggal-lahir-anak" max="{{ $todayDateAttr }}" onchange="validateBusuiChildHints('tambah')" class="form-control" required>
                                <div id="tambah-child-age-hint" class="fs-8 mt-1"></div>
                            </div>
                        </div>
                        <div>
                            <label class="form-label fw-semibold">LILA Anak (cm)</label>
                            <input type="number" step="0.1" min="0" name="lila_anak" class="form-control" placeholder="Contoh: 14.5">
                        </div>
                    @elseif ($hasMotherCompanion)
                        <div class="separator separator-dashed my-2"></div>
                        <div class="text-muted fw-bold text-uppercase fs-8">Data Ibu (Wajib untuk {{ $kategori->nama }})</div>
                        @if ($masterIbuList->isNotEmpty())
                            <div>
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                    <label class="form-label fw-semibold fs-7 mb-0">Ambil dari Master Ibu (opsional)</label>
                                    <button type="button" id="tambah-master-ibu-companion-cancel-btn" class="btn btn-sm btn-light-danger py-1 px-2 fs-8 d-none" onclick="cancelMasterIbuCompanion('tambah')">
                                        <i class="bi bi-x-circle me-1"></i>Batal pakai Master
                                    </button>
                                </div>
                                <select id="tambah-master-ibu-companion" class="form-select form-select-sm" data-ajax-url="{{ route('master-ibu.search') }}" data-allow-clear="1" data-placeholder="-- Pilih ibu yang sudah tersimpan di Master Ibu --" onchange="applyMasterIbuToCompanion(this, 'tambah')">
                                    <option value="">-- Pilih ibu yang sudah tersimpan di Master Ibu --</option>
                                    @foreach ($masterIbuList as $ibu)
                                        <option value="{{ $ibu->id }}"
                                                data-nama="{{ $ibu->nama }}"
                                                data-nik="{{ $ibu->nik }}"
                                                data-tgl="{{ $ibu->tanggal_lahir?->format('Y-m-d') ?? '' }}">
                                            {{ $ibu->nama }} — {{ $ibu->nik }}{{ $ibu->tanggal_lahir ? ' (' . $ibu->tanggal_lahir->format('d/m/Y') . ')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div>
                            <label class="form-label fw-semibold required">Nama Ibu</label>
                            <input type="text" name="nama_ibu" id="tambah-nama-ibu" class="form-control" required placeholder="Nama lengkap ibu">
                        </div>
                        <div>
                            <label class="form-label fw-semibold">Tanggal Lahir Ibu <span class="text-muted fw-normal fs-8">(Internal Master Ibu)</span></label>
                            <input type="date" name="tanggal_lahir_ibu" id="tambah-tanggal-lahir-ibu" max="{{ $todayDateAttr }}" onchange="validateMotherNikHint('tambah')" class="form-control">
                            <div id="tambah-ibu-age-hint" class="fs-8 mt-1"></div>
                            <div class="form-text fs-8">Disimpan utuh di Master Ibu &amp; untuk cek NIK Ibu; tidak ikut diekspor ke template-04.</div>
                        </div>
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label fw-semibold required mb-0">NIK Ibu (16 Digit)</label>
                                <span id="tambah-nik-ibu-counter" class="badge badge-light fw-semibold fs-8">0 / 16</span>
                            </div>
                            <input type="text" name="nik_ibu" id="tambah-nik-ibu" inputmode="numeric" maxlength="16" minlength="16" pattern="[0-9]{16}" oninput="handleNikInput(this, 'tambah-nik-ibu-counter'); validateMotherNikHint('tambah'); scheduleManualNikLookup('tambah', 'companion')" class="form-control" required placeholder="16 digit NIK ibu">
                            <div id="tambah-nik-ibu-hint" class="fs-8 mt-1"></div>
                            <div id="tambah-nik-ibu-master-hint" class="fs-8 mt-1"></div>
                        </div>
                    @endif

                    @if ($kolomList->isNotEmpty())
                        <div class="separator separator-dashed my-2"></div>
                        <div class="text-muted fw-bold text-uppercase fs-8">Kolom Tambahan</div>
                        @foreach ($kolomList as $kolom)
                            <div>
                                <label class="form-label fw-semibold {{ $kolom->wajib ? 'required' : '' }}">
                                    {{ $kolom->nama_kolom }}
                                </label>
                                @if ($kolom->tipe_data === 'select')
                                    <select name="kolom[{{ $kolom->id }}]" class="form-select" @required($kolom->wajib)>
                                        <option value="">-- Pilih --</option>
                                        @foreach ($kolom->opsiList() as $opt)
                                            <option value="{{ $opt }}">{{ $opt }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($kolom->tipe_data === 'number')
                                    <input type="number" step="0.1" min="0" name="kolom[{{ $kolom->id }}]" class="form-control" @required($kolom->wajib)>
                                @elseif ($kolom->tipe_data === 'date')
                                    <input type="date" name="kolom[{{ $kolom->id }}]" class="form-control" @required($kolom->wajib)>
                                @else
                                    <input type="text" name="kolom[{{ $kolom->id }}]" class="form-control" @required($kolom->wajib)>
                                @endif
                            </div>
                        @endforeach
                    @endif
                </div>
                <div class="card-footer d-flex justify-content-end gap-2 p-4">
                    <button type="button" class="btn btn-light" onclick="cancelTambahModal()">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit (Super Admin & Petugas Dusun untuk dusunnya) --}}
    <div id="modal-edit" class="mbg-modal-backdrop" onclick="if (event.target === this) closeModal('modal-edit')">
        <div class="card mbg-modal-dialog">
            <div class="card-header">
                <h3 class="card-title fw-bold">Edit Data {{ $kategori->nama }}</h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeModal('modal-edit')">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>
            <form id="form-edit" method="POST" action="" onsubmit="return checkPenerimaNikBeforeSubmit(event, this, 'edit')">
                @csrf
                @method('PUT')
                <input type="hidden" name="expected_updated_at" id="edit-updated-at" value="">
                <div class="card-body p-6 d-flex flex-column gap-4">
                    <div>
                        <label class="form-label fw-semibold required">Dusun</label>
                        @if ($isSuperAdmin)
                            <select name="dusun_id" id="edit-dusun-id" class="form-select" required>
                                @foreach ($dusunList as $dusun)
                                    <option value="{{ $dusun->id }}">{{ $dusun->nama }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="hidden" name="dusun_id" value="{{ $user?->dusun_id }}">
                            <input type="text" class="form-control bg-light" value="{{ $user?->dusun?->nama }}" disabled>
                        @endif
                    </div>
                        <div class="p-3 rounded bg-light-primary fs-8 text-gray-800 fw-semibold">
                            <i class="bi bi-info-circle-fill text-primary me-1"></i>
                            @if ($hasChildCompanion)
                                Kategori <strong>Ibu Menyusui</strong> khusus <strong>Perempuan (P)</strong>. Kolom utama di bawah adalah <strong>data Ibu</strong>, sedangkan data <strong>Anak Pendamping</strong> (aturan template Excel: maks. 2 tahun) diisi di bagian bawah.
                            @elseif ($isBumil)
                                Kategori <strong>Ibu Hamil</strong> khusus <strong>Perempuan (P)</strong>. Kolom utama di bawah adalah <strong>data Ibu</strong>.
                            @elseif ($kategori->kode === 'batita')
                                Kategori <strong>Batita</strong> (di bawah 3 tahun; saat export Excel masuk <strong>POS - Balita 6–59 bulan</strong>). Data tetap bisa diperbarui meski melewati batas usia dan akan diberi peringatan pindah kategori.
                            @else
                                Kategori <strong>Balita</strong> (aturan template Excel <strong>POS - Balita: 6–59 bulan</strong>). Data tetap bisa diperbarui dan akan ditandai peringatan jika di luar rentang usia.
                            @endif
                        </div>
                        <div>
                            <label class="form-label fw-semibold required">{{ $femaleOnly ? 'Nama Ibu' : 'Nama Anak' }}</label>
                            <input type="text" name="nama" id="edit-nama" class="form-control" required>
                        </div>
                        <div class="row g-4">
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-semibold required">{{ $femaleOnly ? 'Tanggal Lahir Ibu' : 'Tanggal Lahir Anak' }}</label>
                                <input type="date" name="tanggal_lahir" id="edit-tanggal-lahir" max="{{ $todayDateAttr }}" onchange="validatePenerimaHints('edit')" class="form-control" required>
                                <div id="edit-age-hint" class="fs-8 mt-1"></div>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-semibold required">Jenis Kelamin</label>
                                <select name="jenis_kelamin" id="edit-jenis-kelamin" onchange="validatePenerimaHints('edit')" class="form-select" required>
                                    @unless ($femaleOnly)
                                        <option value="L">Laki-laki (L)</option>
                                    @endunless
                                    <option value="P">Perempuan (P)</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label fw-semibold required mb-0">{{ $femaleOnly ? 'NIK Ibu (16 Digit)' : 'NIK Anak / NISN (16 Digit)' }}</label>
                                <span id="edit-nik-counter" class="badge badge-light fw-semibold fs-8">0 / 16</span>
                            </div>
                            <input type="text" name="nik" id="edit-nik" inputmode="numeric" maxlength="16" minlength="16" pattern="[0-9]{16}" oninput="handleNikInput(this, 'edit-nik-counter'); validatePenerimaHints('edit')" class="form-control" required>
                            <div id="edit-nik-hint" class="fs-8 mt-1"></div>
                        </div>

                        <div class="row g-4">
                            @if ($isBumil)
                                <div class="col-12 col-sm-6">
                                    <label class="form-label fw-semibold">HPHT</label>
                                    <input type="date" name="hpht" id="edit-hpht" max="{{ $todayDateAttr }}" onchange="validateHphtHint('edit')" class="form-control">
                                    <div id="edit-hpht-hint" class="fs-8 mt-1"></div>
                                </div>
                            @endif
                            <div class="col-12 {{ $isBumil ? 'col-sm-6' : '' }}">
                                <label class="form-label fw-semibold">LILA (cm)</label>
                                <input type="number" step="0.1" min="0" name="lila" id="edit-lila" class="form-control">
                            </div>
                        </div>

                        @if ($hasChildCompanion)
                            <div class="separator separator-dashed my-2"></div>
                            <div class="text-muted fw-bold text-uppercase fs-8">Anak Pendamping (Wajib untuk Ibu Menyusui)</div>
                            <div>
                                <label class="form-label fw-semibold required">Nama Anak</label>
                                <input type="text" name="nama_anak" id="edit-nama-anak" class="form-control" required>
                            </div>
                            <div class="row g-4">
                                <div class="col-12 col-sm-6">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="form-label fw-semibold required mb-0">NIK Anak (16 Digit)</label>
                                        <span id="edit-nik-anak-counter" class="badge badge-light fw-semibold fs-8">0 / 16</span>
                                    </div>
                                    <input type="text" name="nik_anak" id="edit-nik-anak" inputmode="numeric" maxlength="16" minlength="16" pattern="[0-9]{16}" oninput="handleNikInput(this, 'edit-nik-anak-counter'); validateBusuiChildHints('edit')" class="form-control" required>
                                    <div id="edit-nik-anak-hint" class="fs-8 mt-1"></div>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label class="form-label fw-semibold required">Tanggal Lahir Anak</label>
                                    <input type="date" name="tanggal_lahir_anak" id="edit-tanggal-lahir-anak" max="{{ $todayDateAttr }}" onchange="validateBusuiChildHints('edit')" class="form-control" required>
                                    <div id="edit-child-age-hint" class="fs-8 mt-1"></div>
                                </div>
                            </div>
                            <div>
                                <label class="form-label fw-semibold">LILA Anak (cm)</label>
                                <input type="number" step="0.1" min="0" name="lila_anak" id="edit-lila-anak" class="form-control" placeholder="Contoh: 14.5">
                            </div>
                        @elseif ($hasMotherCompanion)
                            <div class="separator separator-dashed my-2"></div>
                            <div class="text-muted fw-bold text-uppercase fs-8">Data Ibu (Lengkapi untuk {{ $kategori->nama }})</div>
                            @if ($masterIbuList->isNotEmpty())
                                <div>
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                        <label class="form-label fw-semibold fs-7 mb-0">Ambil dari Master Ibu (opsional)</label>
                                        <button type="button" id="edit-master-ibu-companion-cancel-btn" class="btn btn-sm btn-light-danger py-1 px-2 fs-8 d-none" onclick="cancelMasterIbuCompanion('edit')">
                                            <i class="bi bi-x-circle me-1"></i>Batal pakai Master
                                        </button>
                                    </div>
                                    <select id="edit-master-ibu-companion" class="form-select form-select-sm" data-ajax-url="{{ route('master-ibu.search') }}" data-allow-clear="1" data-placeholder="-- Pilih ibu yang sudah tersimpan di Master Ibu --" onchange="applyMasterIbuToCompanion(this, 'edit')">
                                        <option value="">-- Pilih ibu yang sudah tersimpan di Master Ibu --</option>
                                        @foreach ($masterIbuList as $ibu)
                                            <option value="{{ $ibu->id }}"
                                                    data-nama="{{ $ibu->nama }}"
                                                    data-nik="{{ $ibu->nik }}"
                                                    data-tgl="{{ $ibu->tanggal_lahir?->format('Y-m-d') ?? '' }}">
                                                {{ $ibu->nama }} — {{ $ibu->nik }}{{ $ibu->tanggal_lahir ? ' (' . $ibu->tanggal_lahir->format('d/m/Y') . ')' : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <div>
                                <label class="form-label fw-semibold">Nama Ibu</label>
                                <input type="text" name="nama_ibu" id="edit-nama-ibu" class="form-control" placeholder="Nama lengkap ibu">
                            </div>
                            <div>
                                <label class="form-label fw-semibold">Tanggal Lahir Ibu <span class="text-muted fw-normal fs-8">(Internal Master Ibu)</span></label>
                                <input type="date" name="tanggal_lahir_ibu" id="edit-tanggal-lahir-ibu" max="{{ $todayDateAttr }}" onchange="validateMotherNikHint('edit')" class="form-control">
                                <div id="edit-ibu-age-hint" class="fs-8 mt-1"></div>
                                <div class="form-text fs-8">Disimpan utuh di Master Ibu &amp; untuk cek NIK Ibu; tidak ikut diekspor ke template-04.</div>
                            </div>
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-semibold mb-0">NIK Ibu (16 Digit)</label>
                                    <span id="edit-nik-ibu-counter" class="badge badge-light fw-semibold fs-8">0 / 16</span>
                                </div>
                                <input type="text" name="nik_ibu" id="edit-nik-ibu" inputmode="numeric" maxlength="16" minlength="16" pattern="[0-9]{16}" oninput="handleNikInput(this, 'edit-nik-ibu-counter'); validateMotherNikHint('edit'); scheduleManualNikLookup('edit', 'companion')" class="form-control" placeholder="16 digit NIK ibu">
                                <div id="edit-nik-ibu-hint" class="fs-8 mt-1"></div>
                                <div id="edit-nik-ibu-master-hint" class="fs-8 mt-1"></div>
                            </div>
                        @endif

                        @if ($kolomList->isNotEmpty())
                            <div class="separator separator-dashed my-2"></div>
                            <div class="text-muted fw-bold text-uppercase fs-8">Kolom Tambahan</div>
                            @foreach ($kolomList as $kolom)
                                <div>
                                    <label class="form-label fw-semibold {{ $kolom->wajib ? 'required' : '' }}">
                                        {{ $kolom->nama_kolom }}
                                    </label>
                                    @if ($kolom->tipe_data === 'select')
                                        <select name="kolom[{{ $kolom->id }}]" id="edit-kolom-{{ $kolom->id }}" class="form-select" @required($kolom->wajib)>
                                            <option value="">-- Pilih --</option>
                                            @foreach ($kolom->opsiList() as $opt)
                                                <option value="{{ $opt }}">{{ $opt }}</option>
                                            @endforeach
                                        </select>
                                    @elseif ($kolom->tipe_data === 'number')
                                        <input type="number" step="0.1" min="0" name="kolom[{{ $kolom->id }}]" id="edit-kolom-{{ $kolom->id }}" class="form-control" @required($kolom->wajib)>
                                    @elseif ($kolom->tipe_data === 'date')
                                        <input type="date" name="kolom[{{ $kolom->id }}]" id="edit-kolom-{{ $kolom->id }}" class="form-control" @required($kolom->wajib)>
                                    @else
                                        <input type="text" name="kolom[{{ $kolom->id }}]" id="edit-kolom-{{ $kolom->id }}" class="form-control" @required($kolom->wajib)>
                                    @endif
                                </div>
                            @endforeach
                        @endif
                    </div>
                    <div class="card-footer d-flex justify-content-end gap-2 p-4">
                        <button type="button" class="btn btn-light" onclick="closeModal('modal-edit')">Batal</button>
                        <button type="submit" class="btn btn-primary">Perbarui</button>
                    </div>
                </form>
            </div>
        </div>

    @if ($moveTarget)
        {{-- Modal Konfirmasi Pindah Kategori --}}
        <div id="modal-pindah" class="mbg-modal-backdrop" onclick="if (event.target === this) closeModal('modal-pindah')">
            <div class="card mbg-modal-dialog mbg-modal-sm">
                <div class="card-header">
                    <h3 class="card-title fw-bold text-info">Pindah Kategori</h3>
                    <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeModal('modal-pindah')">
                        <i class="bi bi-x-lg fs-5"></i>
                    </button>
                </div>
                <form id="form-pindah" method="POST" action="" onsubmit="return checkMoveNikBeforeSubmit(event, this)">
                    @csrf
                    @method('PATCH')
                    @if ($kategori->kode !== 'busui')
                        <input type="hidden" name="target_kode" value="{{ $moveTarget['kode'] }}">
                    @endif
                    <div class="card-body p-6 d-flex flex-column gap-4">
                        <p class="mb-0 text-gray-700 fw-semibold">
                            Pindahkan <strong id="pindah-nama" class="text-gray-900"></strong> dari
                            <strong>{{ $kategori->nama }}</strong> ke <strong id="pindah-target-label">{{ $moveTarget['label'] }}</strong>?
                        </p>
                        @if ($moveTarget['kode'] === 'busui')
                            <div class="separator separator-dashed"></div>
                            <div class="text-muted fw-bold text-uppercase fs-8">Data Anak Pendamping</div>
                            <div>
                                <label class="form-label fw-semibold required">Nama Anak</label>
                                <input type="text" name="nama_anak" class="form-control" required placeholder="Nama lengkap anak">
                            </div>
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-semibold required mb-0">NIK Anak (16 Digit)</label>
                                    <span id="pindah-nik-anak-counter" class="badge badge-light fw-semibold fs-8">0 / 16</span>
                                </div>
                                <input type="text" name="nik_anak" id="pindah-busui-nik-anak" inputmode="numeric" maxlength="16" minlength="16" pattern="[0-9]{16}" oninput="handleNikInput(this, 'pindah-nik-anak-counter'); validateMoveBusuiChildHints()" class="form-control" required placeholder="16 digit NIK anak">
                                <div id="pindah-busui-nik-anak-hint" class="fs-8 mt-1"></div>
                            </div>
                            <div>
                                <label class="form-label fw-semibold required">Tanggal Lahir Anak</label>
                                <input type="date" name="tanggal_lahir_anak" id="pindah-busui-tgl-anak" max="{{ $todayDateAttr }}" onchange="validateMoveBusuiChildHints()" class="form-control" required>
                                <div id="pindah-busui-child-age-hint" class="fs-8 mt-1"></div>
                            </div>
                            <div>
                                <label class="form-label fw-semibold">LILA Anak (cm)</label>
                                <input type="number" step="0.1" min="0" name="lila_anak" class="form-control" placeholder="Contoh: 14.5">
                            </div>
                        @elseif ($moveTarget['kode'] === 'batita')
                            <div class="separator separator-dashed"></div>
                            <div class="text-muted fw-bold text-uppercase fs-8">Lanjutkan Anak ke Batita / Balita (Ibu otomatis menjadi Data Ibu)</div>
                            <div>
                                <label class="form-label fw-semibold required">Kategori Tujuan</label>
                                <select name="target_kode" id="pindah-target-kode" onchange="syncMoveTargetLabel(); validateMoveChildHints(false)" class="form-select" required>
                                    <option value="batita">Batita (Usia &lt; 3 tahun)</option>
                                    <option value="balita">Balita (Usia 3 – &lt; 5 tahun)</option>
                                </select>
                                <div class="form-text fs-8">Otomatis diarahkan ke Balita jika usia anak sudah &ge; 3 tahun (tetap bisa disesuaikan).</div>
                            </div>
                            <div>
                                <label class="form-label fw-semibold required">Nama Anak</label>
                                <input type="text" name="nama_anak" id="pindah-nama-anak" class="form-control" required placeholder="Nama lengkap anak">
                            </div>
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-semibold required mb-0">NIK Anak (16 Digit)</label>
                                    <span id="pindah-nik-anak-counter" class="badge badge-light fw-semibold fs-8">0 / 16</span>
                                </div>
                                <input type="text" name="nik_anak" id="pindah-nik-anak" inputmode="numeric" maxlength="16" minlength="16" pattern="[0-9]{16}" oninput="handleNikInput(this, 'pindah-nik-anak-counter'); validateMoveChildHints(false)" class="form-control" required placeholder="16 digit NIK anak">
                                <div id="pindah-nik-anak-hint" class="fs-8 mt-1"></div>
                            </div>
                            <div class="row g-4">
                                <div class="col-12 col-sm-6">
                                    <label class="form-label fw-semibold required">Tanggal Lahir Anak</label>
                                    <input type="date" name="tanggal_lahir_anak" id="pindah-tgl-anak" max="{{ now()->format('Y-m-d') }}" onchange="validateMoveChildHints(true)" class="form-control" required>
                                    <div id="pindah-tgl-anak-hint" class="fs-8 mt-1"></div>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label class="form-label fw-semibold required">Jenis Kelamin Anak</label>
                                    <select name="jenis_kelamin_anak" id="pindah-jk-anak" onchange="validateMoveChildHints(false)" class="form-select" required>
                                        <option value="L">Laki-laki (L)</option>
                                        <option value="P">Perempuan (P)</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="form-label fw-semibold">LILA Anak (cm)</label>
                                <input type="number" step="0.1" min="0" name="lila_anak" id="pindah-lila-anak" class="form-control" placeholder="Contoh: 14.5">
                            </div>
                        @endif
                    </div>
                    <div class="card-footer d-flex justify-content-end gap-2 p-4">
                        <button type="button" class="btn btn-light" onclick="closeModal('modal-pindah')">Batal</button>
                        <button type="submit" class="btn btn-primary">Ya, Pindahkan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Import Excel --}}
    <div id="modal-import" class="mbg-modal-backdrop" onclick="if (event.target === this) closeModal('modal-import')">
        <div class="card mbg-modal-dialog mbg-modal-sm">
            <div class="card-header">
                <h3 class="card-title fw-bold">Import Excel — {{ $kategori->nama }}</h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeModal('modal-import')">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('penerima.import', ['kategori' => $kategori->kode]) }}" enctype="multipart/form-data">
                @csrf
                <div class="card-body p-6 d-flex flex-column gap-4">
                    <div class="d-flex flex-column gap-2 p-3 rounded bg-light-primary">
                        <div class="text-gray-800 fw-semibold fs-7">
                            Gunakan template Excel resmi untuk kategori <strong>{{ $kategori->nama }}</strong> agar kolom wajib dan kolom dinamis sesuai.
                        </div>
                        <div>
                            <a href="{{ route('penerima.template', ['kategori' => $kategori->kode]) }}"
                               data-no-partial
                               class="btn btn-sm btn-primary">
                                <i class="bi bi-download me-1"></i>Unduh Template {{ $kategori->nama }} (.xlsx)
                            </a>
                        </div>
                    </div>
                    <div>
                        <label class="form-label fw-semibold required">Dusun Tujuan</label>
                        @if ($isSuperAdmin)
                            <select name="dusun_id" class="form-select" required>
                                @foreach ($dusunList as $dusun)
                                    <option value="{{ $dusun->id }}">{{ $dusun->nama }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="hidden" name="dusun_id" value="{{ $user?->dusun_id }}">
                            <input type="text" class="form-control bg-light" value="{{ $user?->dusun?->nama }}" disabled>
                        @endif
                    </div>
                    <div>
                        <label class="form-label fw-semibold required">File Excel (.xlsx / .xls)</label>
                        <input type="file" name="file" accept=".xlsx,.xls" class="form-control" required>
                    </div>
                    <div class="p-3 rounded bg-light">
                        <label class="form-check form-check-sm form-check-custom d-flex align-items-start gap-2 mb-0 cursor-pointer">
                            <input type="checkbox" name="import_all_sheets" value="1" class="form-check-input mt-1" checked>
                            <span class="form-check-label fw-semibold fs-7 text-gray-800">
                                Import semua sheet kategori sekaligus (jika file berisi Bumil, Busui, Batita, Balita)
                            </span>
                        </label>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2 p-4">
                    <button type="button" class="btn btn-light" onclick="closeModal('modal-import')">Batal</button>
                    <button type="submit" class="btn btn-primary">Import</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus --}}
    <div id="modal-hapus" class="mbg-modal-backdrop" onclick="if (event.target === this) closeModal('modal-hapus')">
        <div class="card mbg-modal-dialog mbg-modal-sm">
            <div class="card-header">
                <h3 class="card-title fw-bold text-danger">Hapus Data</h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeModal('modal-hapus')">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>
            <form id="form-hapus" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="card-body p-6">
                    <p class="mb-0 text-gray-700 fw-semibold">
                        Yakin ingin menghapus data <strong id="hapus-nama" class="text-gray-900"></strong>?
                        Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2 p-4">
                    <button type="button" class="btn btn-light" onclick="closeModal('modal-hapus')">Batal</button>
                    <button type="submit" class="btn btn-danger">Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus Massal / Semua --}}
    <div id="modal-hapus-bulk" class="mbg-modal-backdrop" onclick="if (event.target === this) closeModal('modal-hapus-bulk')">
        <div class="card mbg-modal-dialog mbg-modal-sm">
            <div class="card-header">
                <h3 class="card-title fw-bold text-danger" id="hapus-bulk-title">Hapus Data</h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeModal('modal-hapus-bulk')">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>
            <form id="form-hapus-bulk" method="POST" action="{{ route('penerima.bulkDestroy', ['kategori' => $kategori->kode]) }}">
                @csrf
                @method('DELETE')
                <input type="hidden" name="mode" id="hapus-bulk-mode" value="selected">
                <input type="hidden" name="q" value="{{ request('q') }}">
                <input type="hidden" name="dusun_id" value="{{ $isSuperAdmin ? request('dusun_id') : $user?->dusun_id }}">
                <input type="hidden" name="jenis_kelamin" value="{{ request('jenis_kelamin') }}">
                <input type="hidden" name="status_validasi" value="{{ request('status_validasi') }}">
                <div id="hapus-bulk-ids"></div>
                <div class="card-body p-6 d-flex flex-column gap-4">
                    <p class="mb-0 text-gray-700 fw-semibold" id="hapus-bulk-message"></p>

                    <div id="hapus-bulk-verify-wrap" class="d-none flex-column gap-3 p-4 rounded bg-light-danger">
                        <div class="fw-bold text-danger fs-7">Verifikasi 2 Langkah Diperlukan</div>
                        <label class="form-check form-check-sm form-check-custom d-flex align-items-start gap-2 mb-0 cursor-pointer">
                            <input type="checkbox" id="hapus-bulk-confirm-check" class="form-check-input mt-1" onchange="updateBulkDeleteVerify()">
                            <span class="form-check-label fw-semibold fs-7 text-gray-800">
                                Langkah 1: Saya mengerti semua data tersebut akan dihapus permanen.
                            </span>
                        </label>
                        <div>
                            <label class="form-label fw-semibold fs-7 text-gray-800 mb-1" for="hapus-bulk-confirm-input">
                                Langkah 2: Ketik <code>HAPUS</code> untuk melanjutkan
                            </label>
                            <input type="text"
                                   id="hapus-bulk-confirm-input"
                                   name="confirm_text"
                                   class="form-control form-control-sm"
                                   autocomplete="off"
                                   placeholder="Ketik HAPUS"
                                   oninput="updateBulkDeleteVerify()">
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2 p-4">
                    <button type="button" class="btn btn-light" onclick="closeModal('modal-hapus-bulk')">Batal</button>
                    <button type="submit" id="hapus-bulk-submit" class="btn btn-danger">Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Konfirmasi Kolom Dinamis Baru Saat Import --}}
    @if (session('pending_import'))
        @php($pendingImport = session('pending_import'))
        <div id="modal-import-confirm" class="mbg-modal-backdrop is-open" onclick="if (event.target === this) closeModal('modal-import-confirm')">
            <div class="card mbg-modal-dialog mbg-modal-sm">
                <div class="card-header">
                    <h3 class="card-title fw-bold text-warning">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>Kolom Dinamis Baru Terdeteksi
                    </h3>
                    <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeModal('modal-import-confirm')">
                        <i class="bi bi-x-lg fs-5"></i>
                    </button>
                </div>
                <form method="POST" action="{{ route('penerima.import', ['kategori' => $kategori->kode]) }}">
                    @csrf
                    <input type="hidden" name="pending_import_token" value="{{ $pendingImport['token'] }}">
                    <input type="hidden" name="dusun_id" value="{{ $pendingImport['dusun_id'] }}">
                    <input type="hidden" name="import_all_sheets" value="{{ $pendingImport['import_all_sheets'] ? '1' : '0' }}">
                    <div class="card-body p-6 d-flex flex-column gap-4">
                        <p class="mb-0 text-gray-700 fw-semibold">
                            File Excel Anda memiliki kolom dinamis yang belum terdaftar di sistem:
                        </p>
                        <ul class="mb-0 ps-5 text-gray-900 fw-bold">
                            @foreach ($pendingImport['missing_columns'] as $colLabel)
                                <li>{{ $colLabel }}</li>
                            @endforeach
                        </ul>
                        <p class="mb-0 text-muted fs-7">
                            @if ($isSuperAdmin)
                                Pilih <strong>Tambahkan Otomatis &amp; Import</strong> agar kolom tersebut langsung dibuatkan di sistem beserta nilainya, atau <strong>Lewati Kolom Baru</strong> untuk mengimpor data utama saja.
                            @else
                                Kolom dinamis baru hanya dapat ditambahkan oleh Super Admin. Pilih <strong>Lewati Kolom Baru &amp; Import</strong> untuk tetap mengimpor data utama ke wilayah Anda.
                            @endif
                        </p>
                    </div>
                    <div class="card-footer d-flex flex-wrap justify-content-end gap-2 p-4">
                        <button type="submit" name="cancel_import" value="1" class="btn btn-light">Batal</button>
                        <button type="submit" name="skip_missing_kolom" value="1" class="btn {{ $isSuperAdmin ? 'btn-light-warning' : 'btn-primary' }}">
                            {{ $isSuperAdmin ? 'Lewati Kolom Baru' : 'Lewati Kolom Baru & Import' }}
                        </button>
                        @if ($isSuperAdmin)
                            <button type="submit" name="auto_create_kolom" value="1" class="btn btn-primary">Tambahkan Otomatis &amp; Import</button>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Konfirmasi Peringatan NIK Tidak Sesuai (Super Admin & Petugas Dusun) --}}
    <div id="modal-nik-warning" class="mbg-modal-backdrop" style="z-index: 10050;" onclick="if (event.target === this) closeModal('modal-nik-warning')">
        <div class="card mbg-modal-dialog mbg-modal-sm">
            <div class="card-header">
                <h3 class="card-title fw-bold text-warning">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>Peringatan NIK Tidak Sesuai
                </h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeModal('modal-nik-warning')">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>
            <div class="card-body p-6 d-flex flex-column gap-3">
                <p class="mb-0 text-gray-800 fw-semibold">
                    Ditemukan ketidaksesuaian pada NIK yang diinput:
                </p>
                <ul id="nik-warning-list" class="mb-0 ps-5 text-danger fw-semibold fs-7 d-flex flex-column gap-1"></ul>
                <div class="p-3 rounded bg-light-warning text-gray-800 fs-8 fw-semibold">
                    Data tetap bisa disimpan dan akan ditandai warna merah agar mudah diperiksa kembali nanti. Yakin ingin tetap menyimpan?
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end gap-2 p-4">
                <button type="button" class="btn btn-light" onclick="closeModal('modal-nik-warning')">Perbaiki Dulu</button>
                <button type="button" class="btn btn-warning" onclick="confirmNikWarningSubmit()">Tetap Simpan</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('is-open');
        if (window.mbgSyncFormWidgets) window.mbgSyncFormWidgets(el);
    }

    function closeModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('is-open');
    }

    function updateNikCounter(input, counterId) {
        const counter = document.getElementById(counterId);
        if (!input || !counter) return;
        const len = (input.value || '').length;
        counter.textContent = len + ' / 16';
        counter.classList.remove('badge-light', 'badge-light-warning', 'badge-light-success');
        if (len === 16) {
            counter.classList.add('badge-light-success');
        } else if (len > 0) {
            counter.classList.add('badge-light-warning');
        } else {
            counter.classList.add('badge-light');
        }
    }

    function handleNikInput(input, counterId) {
        input.value = input.value.replace(/\D/g, '').slice(0, 16);
        updateNikCounter(input, counterId);
    }

    function subtractMonthsDate(baseDate, months) {
        if (window.mbgDateUtils) return window.mbgDateUtils.subtractMonthsDate(baseDate, months);
        const d = new Date(baseDate.getFullYear(), baseDate.getMonth() - months, baseDate.getDate());
        return d;
    }

    function formatLocalAgeLabel(dob, now, includeMonths) {
        if (window.mbgDateUtils) return window.mbgDateUtils.formatAgeLabel(dob, now, includeMonths);
        let totalMonths = (now.getFullYear() - dob.getFullYear()) * 12 + (now.getMonth() - dob.getMonth());
        if (now.getDate() < dob.getDate()) totalMonths--;
        totalMonths = Math.max(0, totalMonths);
        const years = Math.floor(totalMonths / 12);
        const remMonths = totalMonths % 12;
        if (years > 0) {
            const base = years + ' thn' + (remMonths > 0 ? ' ' + remMonths + ' bln' : '');
            return includeMonths ? base + ' (' + totalMonths + ' bln)' : base;
        }
        return totalMonths + ' bln';
    }

    function autoFillDobFromNik(nikVal, dobEl, jkEl, mode) {
        if (!window.mbgDateUtils || !dobEl || dobEl.value) return false;
        const parsed = window.mbgDateUtils.parseDobFromNik(nikVal, mode);
        if (!parsed) return false;
        window.mbgDateUtils.setDateInputValue(dobEl, parsed.iso);
        if (jkEl && mode === 'child') {
            jkEl.value = parsed.jk;
            if (window.mbgRefreshSelect2Visual) {
                window.mbgRefreshSelect2Visual(jkEl);
            }
        }
        return true;
    }

    function validatePenerimaHints(prefix) {
        const nikEl = document.getElementById(prefix + '-nik');
        const dobEl = document.getElementById(prefix + '-tanggal-lahir');
        const jkEl = document.getElementById(prefix + '-jenis-kelamin');
        const nikHint = document.getElementById(prefix + '-nik-hint');
        const ageHint = document.getElementById(prefix + '-age-hint');
        const kategoriKode = "{{ $kategori->kode }}";
        const isMotherCategory = kategoriKode === 'bumil' || kategoriKode === 'busui';

        const nikVal = nikEl ? nikEl.value : '';
        if (nikVal.length === 16 && dobEl && !dobEl.value) {
            autoFillDobFromNik(nikVal, dobEl, jkEl, isMotherCategory ? 'mother' : 'child');
        }

        const dobVal = dobEl ? dobEl.value : '';
        const jkVal = jkEl ? jkEl.value : '';

        if (ageHint) {
            if (dobVal && /^\d{4}-\d{2}-\d{2}$/.test(dobVal)) {
                const parts = dobVal.split('-').map(Number);
                const dob = new Date(parts[0], parts[1] - 1, parts[2]);
                const now = new Date();
                const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
                const min6Cutoff = subtractMonthsDate(today, 6);
                const age36Cutoff = subtractMonthsDate(today, 36);
                const age60Cutoff = subtractMonthsDate(today, 60);
                const age12YrCutoff = subtractMonthsDate(today, 144);
                const label = formatLocalAgeLabel(dob, today, !isMotherCategory);

                if (isMotherCategory) {
                    if (dob > min6Cutoff) {
                        ageHint.className = 'fs-8 mt-1 text-danger fw-semibold';
                        ageHint.textContent = '⚠ Usia Ibu: ' + label + ' — Periksa kembali! Pastikan yang diisi Tanggal Lahir Ibu (bukan tanggal lahir anak).';
                    } else if (dob > age12YrCutoff) {
                        ageHint.className = 'fs-8 mt-1 text-warning fw-semibold';
                        ageHint.textContent = '⚠ Usia Ibu: ' + label + ' — Pastikan Tanggal Lahir Ibu sudah benar.';
                    } else {
                        ageHint.className = 'fs-8 mt-1 text-success fw-semibold';
                        ageHint.textContent = '✓ Usia Ibu: ' + label;
                    }
                } else if (dob > min6Cutoff) {
                    ageHint.className = 'fs-8 mt-1 text-danger fw-semibold';
                    ageHint.textContent = '⚠ Usia: ' + label + ' — Di bawah 6 bln (aturan template Excel). Tetap bisa disimpan dengan peringatan.';
                } else if (dob <= age60Cutoff) {
                    ageHint.className = 'fs-8 mt-1 text-danger fw-semibold';
                    ageHint.textContent = '⚠ Usia: ' + label + ' — Melebihi 59 bln (aturan template Excel POS - Balita). Tetap bisa disimpan dengan peringatan.';
                } else if (kategoriKode === 'batita' && dob <= age36Cutoff) {
                    ageHint.className = 'fs-8 mt-1 text-warning fw-semibold';
                    ageHint.textContent = '⚠ Usia: ' + label + ' (≥ 3 thn) — Tetap bisa disimpan, lalu disarankan pindah ke kategori Balita.';
                } else {
                    ageHint.className = 'fs-8 mt-1 text-success fw-semibold';
                    ageHint.textContent = '✓ Usia: ' + label;
                }
            } else {
                ageHint.textContent = '';
            }
        }

        if (nikHint) {
            if (nikVal.length === 16 && dobVal && /^\d{4}-\d{2}-\d{2}$/.test(dobVal) && (jkVal === 'L' || jkVal === 'P')) {
                const parts = dobVal.split('-');
                const dd = String(parseInt(parts[2], 10) + (jkVal === 'P' ? 40 : 0)).padStart(2, '0');
                const expected = dd + parts[1] + parts[0].slice(-2);
                const actual = nikVal.slice(6, 12);
                if (actual === expected) {
                    nikHint.className = 'fs-8 mt-1 text-success fw-semibold';
                    nikHint.textContent = '✓ NIK cocok dengan Tanggal Lahir & Jenis Kelamin.';
                } else {
                    nikHint.className = 'fs-8 mt-1 text-danger fw-semibold';
                    nikHint.textContent = '⚠ Digit 7–12 NIK (' + actual + ') tidak sesuai Tgl Lahir/JK (seharusnya ' + expected + ').';
                }
            } else {
                nikHint.textContent = '';
            }
        }

        if (kategoriKode === 'busui') {
            validateBusuiChildHints(prefix);
        } else if (kategoriKode === 'batita' || kategoriKode === 'balita') {
            validateMotherNikHint(prefix);
        }
    }

    function validateBusuiChildHints(prefix) {
        const motherDobEl = document.getElementById(prefix + '-tanggal-lahir');
        const childDobEl = document.getElementById(prefix + '-tanggal-lahir-anak');
        const childNikEl = document.getElementById(prefix + '-nik-anak');
        const childAgeHint = document.getElementById(prefix + '-child-age-hint');
        const childNikHint = document.getElementById(prefix + '-nik-anak-hint');

        const childNikVal = childNikEl ? childNikEl.value : '';
        if (childNikVal.length === 16 && childDobEl && !childDobEl.value) {
            autoFillDobFromNik(childNikVal, childDobEl, null, 'child');
        }

        const childDobVal = childDobEl ? childDobEl.value : '';
        const motherDobVal = motherDobEl ? motherDobEl.value : '';

        if (childAgeHint) {
            if (childDobVal && /^\d{4}-\d{2}-\d{2}$/.test(childDobVal)) {
                const parts = childDobVal.split('-').map(Number);
                const childDob = new Date(parts[0], parts[1] - 1, parts[2]);
                const now = new Date();
                const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
                const twoYearsAgo = subtractMonthsDate(today, 24);
                const label = formatLocalAgeLabel(childDob, today, true);

                let motherDob = null;
                if (motherDobVal && /^\d{4}-\d{2}-\d{2}$/.test(motherDobVal)) {
                    const mp = motherDobVal.split('-').map(Number);
                    motherDob = new Date(mp[0], mp[1] - 1, mp[2]);
                }

                if (motherDob && childDob <= motherDob) {
                    childAgeHint.className = 'fs-8 mt-1 text-danger fw-semibold';
                    childAgeHint.textContent = '⚠ Tanggal lahir anak harus setelah Tanggal Lahir Ibu (cek jangan sampai tertukar).';
                } else if (childDob < twoYearsAgo) {
                    const age36Cutoff = subtractMonthsDate(today, 36);
                    const targetText = childDob <= age36Cutoff ? 'Batita / Balita' : 'Batita';
                    childAgeHint.className = 'fs-8 mt-1 text-danger fw-semibold';
                    childAgeHint.textContent = '⚠ Usia Anak: ' + label + ' (> 2 thn aturan template Excel). Tetap bisa disimpan, lalu disarankan pindah ke ' + targetText + '.';
                } else {
                    childAgeHint.className = 'fs-8 mt-1 text-success fw-semibold';
                    childAgeHint.textContent = '✓ Usia Anak: ' + label + ' (sesuai Ibu Menyusui ≤ 2 thn).';
                }
            } else {
                childAgeHint.textContent = '';
            }
        }

        if (childNikHint) {
            if (childNikVal.length === 16 && childDobVal && /^\d{4}-\d{2}-\d{2}$/.test(childDobVal)) {
                const expL = computeNikSegment(childDobVal, 'L');
                const expP = computeNikSegment(childDobVal, 'P');
                const actual = childNikVal.slice(6, 12);
                if (actual === expL || actual === expP) {
                    childNikHint.className = 'fs-8 mt-1 text-success fw-semibold';
                    childNikHint.textContent = '✓ NIK Anak cocok dengan Tanggal Lahir Anak.';
                } else {
                    childNikHint.className = 'fs-8 mt-1 text-danger fw-semibold';
                    childNikHint.textContent = '⚠ Digit 7–12 NIK Anak (' + actual + ') tidak sesuai Tgl Lahir Anak (seharusnya ' + expL + ' / ' + expP + ').';
                }
            } else {
                childNikHint.textContent = '';
            }
        }
    }

    function validateHphtHint(prefix) {
        const hphtEl = document.getElementById(prefix + '-hpht');
        const hphtHint = document.getElementById(prefix + '-hpht-hint');
        if (!hphtHint) return;

        const val = hphtEl ? hphtEl.value : '';
        if (val && /^\d{4}-\d{2}-\d{2}$/.test(val)) {
            const parts = val.split('-').map(Number);
            const hphtDate = new Date(parts[0], parts[1] - 1, parts[2]);
            const now = new Date();
            const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            const elevenMonthsAgo = subtractMonthsDate(today, 11);
            const weeks = Math.max(0, Math.floor((today - hphtDate) / (86400000 * 7)));
            const monthsLabel = formatLocalAgeLabel(hphtDate, today, false);
            if (hphtDate < elevenMonthsAgo) {
                hphtHint.className = 'fs-8 mt-1 text-danger fw-semibold';
                hphtHint.textContent = '⚠ Usia kehamilan: ~' + weeks + ' minggu (' + monthsLabel + ') — > 11 bln aturan template Excel. Tetap bisa disimpan; jika sudah melahirkan, disarankan pindah ke Ibu Menyusui.';
            } else {
                hphtHint.className = 'fs-8 mt-1 text-success fw-semibold';
                hphtHint.textContent = '✓ Usia kehamilan: ~' + weeks + ' minggu (dalam rentang ≤ 11 bln).';
            }
        } else {
            hphtHint.textContent = '';
        }
    }

    function validateMoveBusuiChildHints() {
        const form = document.getElementById('form-pindah');
        const childDobEl = document.getElementById('pindah-busui-tgl-anak');
        const childNikEl = document.getElementById('pindah-busui-nik-anak');
        const childAgeHint = document.getElementById('pindah-busui-child-age-hint');
        const childNikHint = document.getElementById('pindah-busui-nik-anak-hint');

        const childNikVal = childNikEl ? childNikEl.value : '';
        if (childNikVal.length === 16 && childDobEl && !childDobEl.value) {
            autoFillDobFromNik(childNikVal, childDobEl, null, 'child');
        }

        const childDobVal = childDobEl ? childDobEl.value : '';
        const motherDobVal = form ? (form.dataset.motherDob || '') : '';

        if (childAgeHint) {
            if (childDobVal && /^\d{4}-\d{2}-\d{2}$/.test(childDobVal)) {
                const parts = childDobVal.split('-').map(Number);
                const childDob = new Date(parts[0], parts[1] - 1, parts[2]);
                const now = new Date();
                const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
                const twoYearsAgo = subtractMonthsDate(today, 24);
                const label = formatLocalAgeLabel(childDob, today, true);

                let motherDob = null;
                if (motherDobVal && /^\d{4}-\d{2}-\d{2}$/.test(motherDobVal)) {
                    const mp = motherDobVal.split('-').map(Number);
                    motherDob = new Date(mp[0], mp[1] - 1, mp[2]);
                }

                if (motherDob && childDob <= motherDob) {
                    childAgeHint.className = 'fs-8 mt-1 text-danger fw-semibold';
                    childAgeHint.textContent = '⚠ Tanggal lahir anak harus setelah Tanggal Lahir Ibu.';
                } else if (childDob < twoYearsAgo) {
                    childAgeHint.className = 'fs-8 mt-1 text-danger fw-semibold';
                    childAgeHint.textContent = '⚠ Usia Anak: ' + label + ' (> 2 thn aturan template Excel). Tetap bisa dipindahkan, lalu disarankan lanjut pindah ke Batita / Balita.';
                } else {
                    childAgeHint.className = 'fs-8 mt-1 text-success fw-semibold';
                    childAgeHint.textContent = '✓ Usia Anak: ' + label + ' (sesuai Ibu Menyusui ≤ 2 thn).';
                }
            } else {
                childAgeHint.textContent = '';
            }
        }

        if (childNikHint) {
            if (childNikVal.length === 16 && childDobVal && /^\d{4}-\d{2}-\d{2}$/.test(childDobVal)) {
                const expL = computeNikSegment(childDobVal, 'L');
                const expP = computeNikSegment(childDobVal, 'P');
                const actual = childNikVal.slice(6, 12);
                if (actual === expL || actual === expP) {
                    childNikHint.className = 'fs-8 mt-1 text-success fw-semibold';
                    childNikHint.textContent = '✓ NIK Anak cocok dengan Tanggal Lahir Anak.';
                } else {
                    childNikHint.className = 'fs-8 mt-1 text-danger fw-semibold';
                    childNikHint.textContent = '⚠ Digit 7–12 NIK Anak (' + actual + ') tidak sesuai Tgl Lahir Anak (seharusnya ' + expL + ' / ' + expP + ').';
                }
            } else {
                childNikHint.textContent = '';
            }
        }
    }

    function openDeleteModal(actionUrl, nama) {
        const form = document.getElementById('form-hapus');
        const label = document.getElementById('hapus-nama');
        if (!form || !label) return;
        form.action = actionUrl;
        label.textContent = nama;
        openModal('modal-hapus');
    }

    function syncMoveTargetLabel() {
        const targetSelect = document.getElementById('pindah-target-kode');
        const targetLabel = document.getElementById('pindah-target-label');
        if (!targetSelect || !targetLabel) return;
        targetLabel.textContent = targetSelect.value === 'balita' ? 'Balita (Lanjut Anak)' : 'Batita (Lanjut Anak)';
    }

    function validateMoveChildHints(autoSelectTarget) {
        const nikEl = document.getElementById('pindah-nik-anak');
        const dobEl = document.getElementById('pindah-tgl-anak');
        const jkEl = document.getElementById('pindah-jk-anak');
        const targetSelect = document.getElementById('pindah-target-kode');
        const nikHint = document.getElementById('pindah-nik-anak-hint');
        const dobHint = document.getElementById('pindah-tgl-anak-hint');

        const nikVal = nikEl ? nikEl.value : '';
        let autoFilledFromNik = false;
        if (nikVal.length === 16 && dobEl && !dobEl.value) {
            autoFilledFromNik = autoFillDobFromNik(nikVal, dobEl, jkEl, 'child');
        }
        const dobVal = dobEl ? dobEl.value : '';
        const jkVal = jkEl ? jkEl.value : '';

        if (dobHint) {
            if (dobVal && /^\d{4}-\d{2}-\d{2}$/.test(dobVal)) {
                const parts = dobVal.split('-').map(Number);
                const dob = new Date(parts[0], parts[1] - 1, parts[2]);
                const now = new Date();
                const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
                const min6Cutoff = subtractMonthsDate(today, 6);
                const age36Cutoff = subtractMonthsDate(today, 36);
                const age60Cutoff = subtractMonthsDate(today, 60);
                const label = formatLocalAgeLabel(dob, today, true);

                if ((autoSelectTarget || autoFilledFromNik) && targetSelect) {
                    targetSelect.value = dob <= age36Cutoff ? 'balita' : 'batita';
                    syncMoveTargetLabel();
                }

                const chosenTarget = targetSelect ? targetSelect.value : 'batita';

                if (dob > min6Cutoff) {
                    dobHint.className = 'fs-8 mt-1 text-danger fw-semibold';
                    dobHint.textContent = '⚠ Usia ' + label + ' — Di bawah 6 bulan (aturan template Excel: minimal 6 bulan).';
                } else if (dob <= age60Cutoff) {
                    dobHint.className = 'fs-8 mt-1 text-danger fw-semibold';
                    dobHint.textContent = '⚠ Usia ' + label + ' — Melebihi batas 59 bulan (aturan template Excel POS - Balita).';
                } else if (dob <= age36Cutoff) {
                    if (chosenTarget === 'balita') {
                        dobHint.className = 'fs-8 mt-1 text-success fw-semibold';
                        dobHint.textContent = '✓ Usia ' + label + ' (≥ 3 thn) — Langsung masuk kategori Balita.';
                    } else {
                        dobHint.className = 'fs-8 mt-1 text-warning fw-semibold';
                        dobHint.textContent = '⚠ Usia ' + label + ' (≥ 3 thn) — Disarankan pilih tujuan Balita langsung.';
                    }
                } else {
                    dobHint.className = 'fs-8 mt-1 text-success fw-semibold';
                    dobHint.textContent = '✓ Usia ' + label + ' (sesuai standar 6–59 bln).';
                }
            } else {
                dobHint.textContent = '';
            }
        }

        if (nikHint) {
            if (nikVal.length === 16 && dobVal && /^\d{4}-\d{2}-\d{2}$/.test(dobVal) && (jkVal === 'L' || jkVal === 'P')) {
                const parts = dobVal.split('-');
                const dd = String(parseInt(parts[2], 10) + (jkVal === 'P' ? 40 : 0)).padStart(2, '0');
                const expected = dd + parts[1] + parts[0].slice(-2);
                const actual = nikVal.slice(6, 12);
                if (actual === expected) {
                    nikHint.className = 'fs-8 mt-1 text-success fw-semibold';
                    nikHint.textContent = '✓ NIK anak cocok dengan Tanggal Lahir & Jenis Kelamin.';
                } else {
                    nikHint.className = 'fs-8 mt-1 text-danger fw-semibold';
                    nikHint.textContent = '⚠ Jika merah di Excel: ubah digit ke-7 s/d 12 NIK (' + actual + ') menjadi ' + expected + ', atau perbaiki Tanggal Lahir / Jenis Kelamin anak.';
                }
            } else {
                nikHint.textContent = '';
            }
        }
    }

    function openMoveModal(actionUrl, payload) {
        const form = document.getElementById('form-pindah');
        const label = document.getElementById('pindah-nama');
        if (!form || !label) return;
        form.action = actionUrl;
        const nama = (typeof payload === 'object' && payload !== null) ? payload.nama : payload;
        label.textContent = nama || '';

        if (typeof payload === 'object' && payload !== null) {
            form.dataset.motherDob = payload.tanggal_lahir || '';
            const namaAnakEl = document.getElementById('pindah-nama-anak');
            if (namaAnakEl) namaAnakEl.value = payload.nama_anak || '';
            const nikAnakEl = document.getElementById('pindah-nik-anak');
            if (nikAnakEl) {
                nikAnakEl.value = payload.nik_anak || '';
                updateNikCounter(nikAnakEl, 'pindah-nik-anak-counter');
            }
            const tglAnakEl = document.getElementById('pindah-tgl-anak');
            if (tglAnakEl) tglAnakEl.value = payload.tanggal_lahir_anak || '';
            const lilaAnakEl = document.getElementById('pindah-lila-anak');
            if (lilaAnakEl) lilaAnakEl.value = payload.lila_anak || '';
            const jkAnakEl = document.getElementById('pindah-jk-anak');
            if (jkAnakEl && payload.nik_anak && payload.nik_anak.length === 16) {
                const dd = parseInt(payload.nik_anak.slice(6, 8), 10);
                jkAnakEl.value = dd > 40 ? 'P' : 'L';
            }
        } else {
            form.dataset.motherDob = '';
        }

        const busuiNikEl = document.getElementById('pindah-busui-nik-anak');
        if (busuiNikEl) {
            busuiNikEl.value = '';
            updateNikCounter(busuiNikEl, 'pindah-nik-anak-counter');
        }
        const busuiTglEl = document.getElementById('pindah-busui-tgl-anak');
        if (busuiTglEl && window.mbgDateUtils) {
            window.mbgDateUtils.setDateInputValue(busuiTglEl, '');
        }

        openModal('modal-pindah');
        validateMoveChildHints(true);
        validateMoveBusuiChildHints();
        syncMoveTargetLabel();
    }

    function getSelectedRowIds() {
        const ids = new Set();
        document.querySelectorAll('.mbg-row-check:checked').forEach(function (cb) {
            ids.add(cb.value);
        });
        return Array.from(ids);
    }

    function syncSelectionUI() {
        const selectedIds = getSelectedRowIds();
        const countEl = document.getElementById('selected-count');
        const btn = document.getElementById('btn-hapus-terpilih');
        if (countEl) countEl.textContent = selectedIds.length;
        if (btn) btn.disabled = selectedIds.length === 0;

        const allValues = new Set();
        document.querySelectorAll('.mbg-row-check').forEach(function (cb) {
            allValues.add(cb.value);
        });
        const allChecked = allValues.size > 0 && selectedIds.length === allValues.size;
        const desktopAll = document.getElementById('check-all-desktop');
        const mobileAll = document.getElementById('check-all-mobile');
        if (desktopAll) desktopAll.checked = allChecked;
        if (mobileAll) mobileAll.checked = allChecked;
    }

    function toggleSingleRow(value, checked) {
        document.querySelectorAll('.mbg-row-check[value="' + value + '"]').forEach(function (cb) {
            cb.checked = checked;
        });
        syncSelectionUI();
    }

    function toggleAllRows(checked) {
        document.querySelectorAll('.mbg-row-check').forEach(function (cb) {
            cb.checked = checked;
        });
        syncSelectionUI();
    }

    function updateBulkDeleteVerify() {
        const modeInput = document.getElementById('hapus-bulk-mode');
        const submitBtn = document.getElementById('hapus-bulk-submit');
        const checkEl = document.getElementById('hapus-bulk-confirm-check');
        const textEl = document.getElementById('hapus-bulk-confirm-input');
        if (!modeInput || !submitBtn) return;

        if (modeInput.value !== 'all') {
            submitBtn.disabled = false;
            return;
        }

        const checked = !!(checkEl && checkEl.checked);
        const typed = textEl && textEl.value.trim().toUpperCase() === 'HAPUS';
        submitBtn.disabled = !(checked && typed);
    }

    function openBulkDeleteModal(mode) {
        const modeInput = document.getElementById('hapus-bulk-mode');
        const idsContainer = document.getElementById('hapus-bulk-ids');
        const titleEl = document.getElementById('hapus-bulk-title');
        const msgEl = document.getElementById('hapus-bulk-message');
        const verifyWrap = document.getElementById('hapus-bulk-verify-wrap');
        const checkEl = document.getElementById('hapus-bulk-confirm-check');
        const textEl = document.getElementById('hapus-bulk-confirm-input');
        if (!modeInput || !idsContainer || !titleEl || !msgEl) return;

        idsContainer.innerHTML = '';
        modeInput.value = mode;
        if (checkEl) checkEl.checked = false;
        if (textEl) textEl.value = '';

        if (mode === 'all') {
            titleEl.textContent = 'Hapus Semua Data';
            const totalCount = {{ $penerimaList->total() }};
            const isFiltered = {{ request()->hasAny(['q', 'dusun_id', 'jenis_kelamin', 'status_validasi']) ? 'true' : 'false' }};
            msgEl.textContent = isFiltered
                ? 'Yakin ingin menghapus seluruh ' + totalCount + ' data {{ $kategori->nama }} yang sesuai filter saat ini?'
                : 'Yakin ingin menghapus SEMUA ' + totalCount + ' data {{ $kategori->nama }}?';
            if (verifyWrap) {
                verifyWrap.classList.remove('d-none');
                verifyWrap.classList.add('d-flex');
            }
        } else {
            const selectedIds = getSelectedRowIds();
            if (selectedIds.length === 0) return;
            titleEl.textContent = 'Hapus Data Terpilih';
            msgEl.textContent = 'Yakin ingin menghapus ' + selectedIds.length + ' data {{ $kategori->nama }} yang dipilih? Tindakan ini tidak dapat dibatalkan.';
            if (verifyWrap) {
                verifyWrap.classList.add('d-none');
                verifyWrap.classList.remove('d-flex');
            }
            selectedIds.forEach(function (id) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = id;
                idsContainer.appendChild(input);
            });
        }

        updateBulkDeleteVerify();
        openModal('modal-hapus-bulk');
    }

    function validateMotherNikHint(prefix) {
        const nikEl = document.getElementById(prefix + '-nik-ibu');
        const dobEl = document.getElementById(prefix + '-tanggal-lahir-ibu');
        const childDobEl = document.getElementById(prefix + '-tanggal-lahir');
        const hintEl = document.getElementById(prefix + '-nik-ibu-hint');
        const ageHintEl = document.getElementById(prefix + '-ibu-age-hint');

        const nikVal = nikEl ? nikEl.value : '';
        if (nikVal.length === 16 && dobEl && !dobEl.value) {
            autoFillDobFromNik(nikVal, dobEl, null, 'mother');
        }

        const dobVal = dobEl ? dobEl.value : '';
        const childDobVal = childDobEl ? childDobEl.value : '';

        if (ageHintEl) {
            if (dobVal && /^\d{4}-\d{2}-\d{2}$/.test(dobVal)) {
                const parts = dobVal.split('-').map(Number);
                const ibuDob = new Date(parts[0], parts[1] - 1, parts[2]);
                const now = new Date();
                const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
                const age12YrCutoff = subtractMonthsDate(today, 144);
                const label = formatLocalAgeLabel(ibuDob, today, false);

                let childDob = null;
                if (childDobVal && /^\d{4}-\d{2}-\d{2}$/.test(childDobVal)) {
                    const cp = childDobVal.split('-').map(Number);
                    childDob = new Date(cp[0], cp[1] - 1, cp[2]);
                }

                if (childDob && ibuDob >= childDob) {
                    ageHintEl.className = 'fs-8 mt-1 text-danger fw-semibold';
                    ageHintEl.textContent = '⚠ Tanggal Lahir Ibu harus lebih awal dari Tanggal Lahir Anak.';
                } else if (ibuDob > age12YrCutoff) {
                    ageHintEl.className = 'fs-8 mt-1 text-warning fw-semibold';
                    ageHintEl.textContent = '⚠ Usia Ibu: ' + label + ' — Pastikan Tanggal Lahir Ibu sudah benar.';
                } else {
                    ageHintEl.className = 'fs-8 mt-1 text-success fw-semibold';
                    ageHintEl.textContent = '✓ Usia Ibu: ' + label;
                }
            } else {
                ageHintEl.textContent = '';
            }
        }

        if (!hintEl) return;

        if (nikVal.length !== 16) {
            hintEl.textContent = '';
            return;
        }

        if (dobVal && /^\d{4}-\d{2}-\d{2}$/.test(dobVal)) {
            const parts = dobVal.split('-');
            const dd = String(parseInt(parts[2], 10) + 40).padStart(2, '0');
            const expected = dd + parts[1] + parts[0].slice(-2);
            const actual = nikVal.slice(6, 12);
            if (actual === expected) {
                hintEl.className = 'fs-8 mt-1 text-success fw-semibold';
                hintEl.textContent = '✓ NIK Ibu cocok dengan Tanggal Lahir Ibu (Perempuan).';
            } else {
                hintEl.className = 'fs-8 mt-1 text-danger fw-semibold';
                hintEl.textContent = '⚠ Digit 7–12 NIK Ibu (' + actual + ') tidak sesuai Tanggal Lahir Ibu (seharusnya ' + expected + ').';
            }
            return;
        }

        const ddNum = parseInt(nikVal.slice(6, 8), 10);
        const mmNum = parseInt(nikVal.slice(8, 10), 10);
        if (ddNum >= 1 && ddNum <= 31 && mmNum >= 1 && mmNum <= 12) {
            hintEl.className = 'fs-8 mt-1 text-danger fw-semibold';
            hintEl.textContent = '⚠ Digit 7–8 NIK Ibu (' + nikVal.slice(6, 8) + ') menunjukkan Laki-laki (seharusnya 41–71 untuk Perempuan).';
        } else if (ddNum >= 41 && ddNum <= 71 && mmNum >= 1 && mmNum <= 12) {
            const realDay = String(ddNum - 40).padStart(2, '0');
            const realMonth = String(mmNum).padStart(2, '0');
            const yy = nikVal.slice(10, 12);
            hintEl.className = 'fs-8 mt-1 text-muted fw-semibold';
            hintEl.textContent = 'Info dari NIK: Perempuan, perkiraan lahir ' + realDay + '/' + realMonth + '/xx' + yy + '.';
        } else {
            hintEl.textContent = '';
        }
    }

    var mbgNikLookupTimers = {};
    var mbgNikLookupControllers = {};
    var mbgMasterIbuSearchBaseUrl = "{{ route('master-ibu.search') }}";

    function clearElContent(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.textContent = '';
        el.className = 'fs-8 mt-1';
    }

    function renderMasterMainActiveStatus(activeKategori, activeDusun) {
        const box = document.getElementById('tambah-master-ibu-status-hint');
        if (!box) return;
        box.textContent = '';
        if (!activeKategori) {
            box.className = 'mt-2 d-none';
            return;
        }
        box.className = 'mt-2 p-3 rounded bg-light-warning border border-warning border-dashed fs-8 text-gray-800 fw-semibold';
        const icon = document.createElement('i');
        icon.className = 'bi bi-exclamation-triangle-fill text-warning me-1';
        box.appendChild(icon);
        const dusunPart = activeDusun ? ' (' + activeDusun + ')' : '';
        box.appendChild(document.createTextNode(
            'Ibu ini sudah terdaftar aktif di kategori ' + activeKategori + dusunPart + '. Gunakan tombol "Pindah Kategori" jika naik tahap, atau untuk anak kembar daftarkan Anak 2 ke Batita mulai usia 6 bln.'
        ));
    }

    function resetTambahModal() {
        const modalEl = document.getElementById('modal-tambah');
        if (!modalEl) return;
        const form = modalEl.querySelector('form');
        if (form) {
            form.reset();
            delete form.dataset.mbgSubmitting;
            delete form.dataset.nikConfirmed;
        }

        ['tambah-master-ibu-main', 'tambah-master-ibu-companion'].forEach(function (selId) {
            const sel = document.getElementById(selId);
            if (!sel) return;
            sel.value = '';
            sel._mbgSelectedData = null;
            sel.dataset.mbgMasterApplied = '';
            delete sel.dataset.mbgPrevDusun;
            if (window.jQuery && window.jQuery(sel).data('select2')) {
                window.jQuery(sel).select2('close');
            }
            syncSelect2Visual(sel);
        });

        toggleMasterCancelButton('tambah-master-ibu-main-cancel-btn', false);
        toggleMasterCancelButton('tambah-master-ibu-companion-cancel-btn', false);
        renderMasterMainActiveStatus('', '');

        modalEl.querySelectorAll('input').forEach(function (inp) {
            if (inp._flatpickr && window.mbgDateUtils) {
                window.mbgDateUtils.setDateInputValue(inp, '');
            }
        });
        modalEl.querySelectorAll('select.select2-hidden-accessible').forEach(function (sel) {
            syncSelect2Visual(sel);
        });

        ['tambah-nik', 'tambah-nik-anak', 'tambah-nik-ibu'].forEach(function (inputId) {
            const inp = document.getElementById(inputId);
            if (inp) updateNikCounter(inp, inputId + '-counter');
        });

        [
            'tambah-age-hint',
            'tambah-nik-hint',
            'tambah-nik-master-hint',
            'tambah-hpht-hint',
            'tambah-nik-anak-hint',
            'tambah-child-age-hint',
            'tambah-ibu-age-hint',
            'tambah-nik-ibu-hint',
            'tambah-nik-ibu-master-hint'
        ].forEach(clearElContent);

        Object.keys(mbgNikLookupTimers).forEach(function (key) {
            if (key.indexOf('tambah:') === 0) {
                clearTimeout(mbgNikLookupTimers[key]);
                if (mbgNikLookupControllers[key]) {
                    mbgNikLookupControllers[key].abort();
                }
            }
        });
    }

    function cancelTambahModal() {
        resetTambahModal();
        closeModal('modal-tambah');
    }

    function applyManualMasterSync(prefix, role, item) {
        if (!item) return;
        if (role === 'main') {
            const namaEl = document.getElementById(prefix + '-nama');
            const dobEl = document.getElementById(prefix + '-tanggal-lahir');
            const jkEl = document.getElementById(prefix + '-jenis-kelamin');
            const dusunEl = document.getElementById(prefix + '-dusun-id');

            if (namaEl && item.nama) namaEl.value = item.nama;
            if (dobEl && item.tanggal_lahir) {
                if (window.mbgDateUtils) window.mbgDateUtils.setDateInputValue(dobEl, item.tanggal_lahir);
                else dobEl.value = item.tanggal_lahir;
            }
            if (jkEl) {
                jkEl.value = 'P';
                syncSelect2Visual(jkEl);
            }
            if (dusunEl && item.dusun_id != null) {
                dusunEl.value = String(item.dusun_id);
                syncSelect2Visual(dusunEl);
            }
            validatePenerimaHints(prefix);
            const hint = document.getElementById(prefix + '-nik-master-hint');
            if (hint) {
                hint.textContent = '';
                hint.className = 'fs-8 mt-1 text-success fw-semibold';
                hint.textContent = '✓ Data ibu disinkronkan dari Master Ibu: ' + item.nama + '.';
            }
            return;
        }

        const namaIbuEl = document.getElementById(prefix + '-nama-ibu');
        const dobIbuEl = document.getElementById(prefix + '-tanggal-lahir-ibu');
        if (namaIbuEl && item.nama) namaIbuEl.value = item.nama;
        if (dobIbuEl && item.tanggal_lahir) {
            if (window.mbgDateUtils) window.mbgDateUtils.setDateInputValue(dobIbuEl, item.tanggal_lahir);
            else dobIbuEl.value = item.tanggal_lahir;
        }
        validateMotherNikHint(prefix);
        const hint = document.getElementById(prefix + '-nik-ibu-master-hint');
        if (hint) {
            hint.textContent = '';
            hint.className = 'fs-8 mt-1 text-success fw-semibold';
            hint.textContent = '✓ Terhubung & disinkronkan dengan Master Ibu: ' + item.nama + ' (tidak akan duplikat).';
        }
    }

    function scheduleManualNikLookup(prefix, role) {
        const key = prefix + ':' + role;
        const inputId = role === 'main' ? (prefix + '-nik') : (prefix + '-nik-ibu');
        const hintId = role === 'main' ? (prefix + '-nik-master-hint') : (prefix + '-nik-ibu-master-hint');
        const inputEl = document.getElementById(inputId);
        const hintEl = document.getElementById(hintId);
        if (!inputEl || !hintEl) return;

        if (mbgNikLookupTimers[key]) {
            clearTimeout(mbgNikLookupTimers[key]);
        }
        if (mbgNikLookupControllers[key]) {
            mbgNikLookupControllers[key].abort();
            delete mbgNikLookupControllers[key];
        }

        const nikVal = (inputEl.value || '').trim();
        if (!/^\d{16}$/.test(nikVal)) {
            clearElContent(hintId);
            return;
        }

        const kategoriKode = "{{ $kategori->kode }}";
        const isMotherCategory = kategoriKode === 'bumil' || kategoriKode === 'busui';

        mbgNikLookupTimers[key] = setTimeout(function () {
            if (!window.fetch) return;
            const controller = new AbortController();
            mbgNikLookupControllers[key] = controller;
            const url = mbgMasterIbuSearchBaseUrl + '?exact_nik=1&context=' + encodeURIComponent(role) + '&q=' + encodeURIComponent(nikVal);

            fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                signal: controller.signal,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(function (resp) {
                if (!resp.ok) return null;
                return resp.json();
            })
            .then(function (payload) {
                if (!payload || (inputEl.value || '').trim() !== nikVal) return;
                hintEl.textContent = '';

                if (role === 'main') {
                    if (payload.active_recipient) {
                        const act = payload.active_recipient;
                        const dusunPart = act.dusun ? ' (' + act.dusun + ')' : '';
                        hintEl.className = 'fs-8 mt-1 p-2 rounded bg-light-danger text-danger fw-semibold';
                        hintEl.textContent = isMotherCategory
                            ? '⚠ NIK ini sudah terdaftar aktif di ' + act.kategori + dusunPart + '. Gunakan "Pindah Kategori" jika naik tahap, atau daftarkan anak ke-2 ke Batita saat usia ≥ 6 bln.'
                            : '⚠ NIK ini sudah terdaftar aktif di ' + act.kategori + dusunPart + ' (tidak bisa didaftarkan ganda).';
                        return;
                    }

                    if (isMotherCategory && payload.exact) {
                        const item = payload.exact;
                        const tglText = item.tanggal_lahir_label ? ' (' + item.tanggal_lahir_label + ')' : '';
                        hintEl.className = 'fs-8 mt-1 p-2 rounded bg-light-primary text-gray-800 fw-semibold d-flex flex-wrap align-items-center justify-content-between gap-2';
                        const span = document.createElement('span');
                        span.textContent = 'ℹ NIK sudah ada di Master Ibu: ' + item.nama + tglText + '.';
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'btn btn-sm btn-primary py-1 px-2 fs-8';
                        btn.textContent = 'Pakai data Master';
                        btn.addEventListener('click', function () {
                            applyManualMasterSync(prefix, 'main', item);
                        });
                        hintEl.appendChild(span);
                        hintEl.appendChild(btn);
                        return;
                    }

                    hintEl.className = 'fs-8 mt-1';
                    return;
                }

                // Companion (Batita / Balita)
                if (payload.exact) {
                    const item = payload.exact;
                    const namaIbuEl = document.getElementById(prefix + '-nama-ibu');
                    const dobIbuEl = document.getElementById(prefix + '-tanggal-lahir-ibu');
                    const curNama = namaIbuEl ? namaIbuEl.value.trim().toUpperCase() : '';
                    const curDob = dobIbuEl ? dobIbuEl.value.trim() : '';
                    const sameNama = curNama !== '' && curNama === (item.nama || '').trim().toUpperCase();
                    const sameDob = !item.tanggal_lahir || curDob === item.tanggal_lahir;

                    if (sameNama && sameDob) {
                        hintEl.className = 'fs-8 mt-1 text-success fw-semibold';
                        hintEl.textContent = '✓ Terhubung dengan Master Ibu: ' + item.nama + ' (tidak akan duplikat).';
                    } else {
                        const tglText = item.tanggal_lahir_label ? ' (' + item.tanggal_lahir_label + ')' : '';
                        hintEl.className = 'fs-8 mt-1 p-2 rounded bg-light-primary text-gray-800 fw-semibold d-flex flex-wrap align-items-center justify-content-between gap-2';
                        const span = document.createElement('span');
                        span.textContent = 'ℹ NIK sudah ada di Master Ibu: ' + item.nama + tglText + ' (tidak akan duplikat).';
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'btn btn-sm btn-primary py-1 px-2 fs-8';
                        btn.textContent = 'Sinkronkan dari Master';
                        btn.addEventListener('click', function () {
                            applyManualMasterSync(prefix, 'companion', item);
                        });
                        hintEl.appendChild(span);
                        hintEl.appendChild(btn);
                    }
                    return;
                }

                hintEl.className = 'fs-8 mt-1';
            })
            .catch(function () {});
        }, 220);
    }

    function syncSelect2Visual(selectEl) {
        if (!selectEl) return;
        if (window.mbgRefreshSelect2Visual) {
            window.mbgRefreshSelect2Visual(selectEl);
        }
    }

    function resolveSelectedMasterIbu(select) {
        if (!select || !select.value) return null;
        const valStr = String(select.value);

        if (select._mbgSelectedData && String(select._mbgSelectedData.id) === valStr) {
            if (select._mbgSelectedData.nama || select._mbgSelectedData.nik) {
                return select._mbgSelectedData;
            }
        }

        let opt = null;
        for (let i = 0; i < select.options.length; i++) {
            if (String(select.options[i].value) === valStr) {
                opt = select.options[i];
                break;
            }
        }
        if (!opt && select.selectedIndex >= 0) {
            opt = select.options[select.selectedIndex];
        }
        if (!opt) return null;

        const nama = opt.dataset.nama || '';
        const nik = opt.dataset.nik || '';
        const tgl = opt.dataset.tgl || '';
        const dusun = opt.dataset.dusun || '';
        const activeKategori = opt.dataset.activeKategori || '';
        const activeDusun = opt.dataset.activeDusun || '';
        if (!nama && !nik) return null;

        return {
            id: valStr,
            nama: nama,
            nik: nik,
            tgl: tgl,
            dusun: dusun,
            activeKategori: activeKategori,
            activeDusun: activeDusun
        };
    }

    function toggleMasterCancelButton(btnId, show) {
        const btn = document.getElementById(btnId);
        if (!btn) return;
        btn.classList.toggle('d-none', !show);
    }

    function clearMasterIbuMainFields(select) {
        const namaEl = document.getElementById('tambah-nama');
        const nikEl = document.getElementById('tambah-nik');
        const dobEl = document.getElementById('tambah-tanggal-lahir');
        const dusunEl = document.getElementById('tambah-dusun-id');

        if (namaEl) namaEl.value = '';
        if (nikEl) {
            nikEl.value = '';
            updateNikCounter(nikEl, 'tambah-nik-counter');
        }
        if (dobEl) {
            if (window.mbgDateUtils) {
                window.mbgDateUtils.setDateInputValue(dobEl, '');
            } else {
                dobEl.value = '';
            }
        }
        if (dusunEl && select && select.dataset.mbgPrevDusun) {
            dusunEl.value = select.dataset.mbgPrevDusun;
            syncSelect2Visual(dusunEl);
        }
        if (select) {
            select.dataset.mbgMasterApplied = '';
            delete select.dataset.mbgPrevDusun;
        }
        toggleMasterCancelButton('tambah-master-ibu-main-cancel-btn', false);
        renderMasterMainActiveStatus('', '');
        clearElContent('tambah-nik-master-hint');
        validatePenerimaHints('tambah');
    }

    function cancelMasterIbuMain() {
        const select = document.getElementById('tambah-master-ibu-main');
        if (select) {
            select.value = '';
            select._mbgSelectedData = null;
            if (window.jQuery && window.jQuery(select).data('select2')) {
                window.jQuery(select).select2('close');
            }
            syncSelect2Visual(select);
        }
        clearMasterIbuMainFields(select);
    }

    function applyMasterIbuToMain(select) {
        if (!select) return;
        if (!select.value) {
            if (select.dataset.mbgMasterApplied === '1') {
                clearMasterIbuMainFields(select);
            } else {
                toggleMasterCancelButton('tambah-master-ibu-main-cancel-btn', false);
                renderMasterMainActiveStatus('', '');
            }
            return;
        }

        const data = resolveSelectedMasterIbu(select);
        if (!data) return;

        const namaEl = document.getElementById('tambah-nama');
        const nikEl = document.getElementById('tambah-nik');
        const dobEl = document.getElementById('tambah-tanggal-lahir');
        const jkEl = document.getElementById('tambah-jenis-kelamin');
        const dusunEl = document.getElementById('tambah-dusun-id');

        if (dusunEl && select.dataset.mbgMasterApplied !== '1') {
            select.dataset.mbgPrevDusun = dusunEl.value || '';
        }

        if (namaEl && data.nama) namaEl.value = data.nama;
        if (nikEl && data.nik) {
            nikEl.value = data.nik;
            updateNikCounter(nikEl, 'tambah-nik-counter');
        }
        if (dobEl) {
            if (window.mbgDateUtils) {
                window.mbgDateUtils.setDateInputValue(dobEl, data.tgl || '');
            } else {
                dobEl.value = data.tgl || '';
            }
        }
        if (jkEl) {
            jkEl.value = 'P';
            syncSelect2Visual(jkEl);
        }
        if (dusunEl && data.dusun) {
            dusunEl.value = data.dusun;
            syncSelect2Visual(dusunEl);
        }

        select.dataset.mbgMasterApplied = '1';
        toggleMasterCancelButton('tambah-master-ibu-main-cancel-btn', true);
        renderMasterMainActiveStatus(data.activeKategori || '', data.activeDusun || '');
        clearElContent('tambah-nik-master-hint');
        validatePenerimaHints('tambah');
    }

    function clearMasterIbuCompanionFields(select, prefix) {
        const namaEl = document.getElementById(prefix + '-nama-ibu');
        const nikEl = document.getElementById(prefix + '-nik-ibu');
        const dobEl = document.getElementById(prefix + '-tanggal-lahir-ibu');
        const orig = (prefix === 'edit' && select && select._mbgOriginalMother)
            ? select._mbgOriginalMother
            : { nama: '', nik: '', tgl: '' };

        if (namaEl) namaEl.value = orig.nama || '';
        if (nikEl) {
            nikEl.value = orig.nik || '';
            updateNikCounter(nikEl, prefix + '-nik-ibu-counter');
        }
        if (dobEl) {
            if (window.mbgDateUtils) {
                window.mbgDateUtils.setDateInputValue(dobEl, orig.tgl || '');
            } else {
                dobEl.value = orig.tgl || '';
            }
        }
        if (select) {
            select.dataset.mbgMasterApplied = '';
        }
        toggleMasterCancelButton(prefix + '-master-ibu-companion-cancel-btn', false);
        clearElContent(prefix + '-nik-ibu-master-hint');
        validateMotherNikHint(prefix);
    }

    function cancelMasterIbuCompanion(prefix) {
        const select = document.getElementById(prefix + '-master-ibu-companion');
        if (select) {
            select.value = '';
            select._mbgSelectedData = null;
            if (window.jQuery && window.jQuery(select).data('select2')) {
                window.jQuery(select).select2('close');
            }
            syncSelect2Visual(select);
        }
        clearMasterIbuCompanionFields(select, prefix);
    }

    function applyMasterIbuToCompanion(select, prefix) {
        if (!select) return;
        if (!select.value) {
            if (select.dataset.mbgMasterApplied === '1') {
                clearMasterIbuCompanionFields(select, prefix);
            } else {
                toggleMasterCancelButton(prefix + '-master-ibu-companion-cancel-btn', false);
            }
            return;
        }

        const data = resolveSelectedMasterIbu(select);
        if (!data) return;

        const namaEl = document.getElementById(prefix + '-nama-ibu');
        const nikEl = document.getElementById(prefix + '-nik-ibu');
        const dobEl = document.getElementById(prefix + '-tanggal-lahir-ibu');

        if (namaEl && data.nama) namaEl.value = data.nama;
        if (nikEl && data.nik) {
            nikEl.value = data.nik;
            updateNikCounter(nikEl, prefix + '-nik-ibu-counter');
        }
        if (dobEl) {
            if (window.mbgDateUtils) {
                window.mbgDateUtils.setDateInputValue(dobEl, data.tgl || '');
            } else {
                dobEl.value = data.tgl || '';
            }
        }

        select.dataset.mbgMasterApplied = '1';
        toggleMasterCancelButton(prefix + '-master-ibu-companion-cancel-btn', true);
        clearElContent(prefix + '-nik-ibu-master-hint');
        validateMotherNikHint(prefix);
    }

    var mbgPendingNikForm = null;

    function computeNikSegment(dobVal, jkVal) {
        if (!dobVal || !/^\d{4}-\d{2}-\d{2}$/.test(dobVal)) return null;
        const parts = dobVal.split('-');
        const dd = String(parseInt(parts[2], 10) + (jkVal === 'P' ? 40 : 0)).padStart(2, '0');
        return dd + parts[1] + parts[0].slice(-2);
    }

    function openNikWarningModal(form, issues) {
        const listEl = document.getElementById('nik-warning-list');
        if (!listEl) return true;
        listEl.innerHTML = '';
        issues.forEach(function (msg) {
            const li = document.createElement('li');
            li.textContent = msg;
            listEl.appendChild(li);
        });
        mbgPendingNikForm = form;
        openModal('modal-nik-warning');
        return false;
    }

    function confirmNikWarningSubmit() {
        const form = mbgPendingNikForm;
        mbgPendingNikForm = null;
        closeModal('modal-nik-warning');
        if (!form) return;
        delete form.dataset.mbgSubmitting;
        form.dataset.nikConfirmed = '1';
        form.submit();
    }

    function checkPenerimaNikBeforeSubmit(event, form, prefix) {
        if (form.dataset.nikConfirmed === '1') {
            form.dataset.nikConfirmed = '';
            return true;
        }

        const issues = [];

        const nikEl = document.getElementById(prefix + '-nik');
        const dobEl = document.getElementById(prefix + '-tanggal-lahir');
        const jkEl = document.getElementById(prefix + '-jenis-kelamin');
        if (nikEl && dobEl && jkEl && nikEl.value.length === 16) {
            const expected = computeNikSegment(dobEl.value, jkEl.value);
            const actual = nikEl.value.slice(6, 12);
            if (expected && actual !== expected) {
                issues.push('NIK penerima digit 7–12 (' + actual + ') tidak sesuai Tgl Lahir/JK (seharusnya ' + expected + ').');
            }
        }

        const nikIbuEl = document.getElementById(prefix + '-nik-ibu');
        const dobIbuEl = document.getElementById(prefix + '-tanggal-lahir-ibu');
        if (nikIbuEl && nikIbuEl.value.length === 16) {
            if (dobIbuEl && dobIbuEl.value) {
                const expectedIbu = computeNikSegment(dobIbuEl.value, 'P');
                const actualIbu = nikIbuEl.value.slice(6, 12);
                if (expectedIbu && actualIbu !== expectedIbu) {
                    issues.push('NIK Ibu digit 7–12 (' + actualIbu + ') tidak sesuai Tgl Lahir Ibu (seharusnya ' + expectedIbu + ').');
                }
            } else {
                const ddIbu = parseInt(nikIbuEl.value.slice(6, 8), 10);
                if (ddIbu >= 1 && ddIbu <= 31) {
                    issues.push('Digit 7–8 NIK Ibu (' + nikIbuEl.value.slice(6, 8) + ') menunjukkan Laki-laki (seharusnya 41–71 untuk Perempuan).');
                }
            }
        }

        const nikAnakEl = document.getElementById(prefix + '-nik-anak');
        const dobAnakEl = document.getElementById(prefix + '-tanggal-lahir-anak');
        if (nikAnakEl && dobAnakEl && nikAnakEl.value.length === 16 && dobAnakEl.value) {
            const expL = computeNikSegment(dobAnakEl.value, 'L');
            const expP = computeNikSegment(dobAnakEl.value, 'P');
            const actAnak = nikAnakEl.value.slice(6, 12);
            if (expL && expP && actAnak !== expL && actAnak !== expP) {
                issues.push('NIK Anak digit 7–12 (' + actAnak + ') tidak sesuai Tgl Lahir Anak (seharusnya ' + expL + ' untuk L atau ' + expP + ' untuk P).');
            }
        }

        if (issues.length > 0) {
            event.preventDefault();
            return openNikWarningModal(form, issues);
        }

        return true;
    }

    function checkMoveNikBeforeSubmit(event, form) {
        if (form.dataset.nikConfirmed === '1') {
            form.dataset.nikConfirmed = '';
            return true;
        }

        const issues = [];
        const nikEl = document.getElementById('pindah-nik-anak');
        const dobEl = document.getElementById('pindah-tgl-anak');
        const jkEl = document.getElementById('pindah-jk-anak');
        if (nikEl && dobEl && jkEl && nikEl.value.length === 16) {
            const expected = computeNikSegment(dobEl.value, jkEl.value);
            const actual = nikEl.value.slice(6, 12);
            if (expected && actual !== expected) {
                issues.push('NIK Anak digit 7–12 (' + actual + ') tidak sesuai Tgl Lahir/JK Anak (seharusnya ' + expected + ').');
            }
        } else {
            const busuiNik = form.querySelector('input[name="nik_anak"]');
            const busuiDob = form.querySelector('input[name="tanggal_lahir_anak"]');
            if (busuiNik && busuiDob && busuiNik.value.length === 16 && busuiDob.value) {
                const expL = computeNikSegment(busuiDob.value, 'L');
                const expP = computeNikSegment(busuiDob.value, 'P');
                const act = busuiNik.value.slice(6, 12);
                if (expL && expP && act !== expL && act !== expP) {
                    issues.push('NIK Anak digit 7–12 (' + act + ') tidak sesuai Tgl Lahir Anak (seharusnya ' + expL + ' untuk L atau ' + expP + ' untuk P).');
                }
            }
        }

        if (issues.length > 0) {
            event.preventDefault();
            return openNikWarningModal(form, issues);
        }

        return true;
    }

    function openEditModal(data) {
        const form = document.getElementById('form-edit');
        if (!form) return;
        form.action = "{{ url('/penerima/' . $kategori->kode) }}/" + data.id;
        const editUpdatedAt = document.getElementById('edit-updated-at');
        if (editUpdatedAt) editUpdatedAt.value = data.updated_at || '';
        const editDusun = document.getElementById('edit-dusun-id');
        if (editDusun) editDusun.value = data.dusun_id;
        const editNik = document.getElementById('edit-nik');
        editNik.value = data.nik;
        updateNikCounter(editNik, 'edit-nik-counter');
        document.getElementById('edit-nama').value = data.nama;
        document.getElementById('edit-tanggal-lahir').value = data.tanggal_lahir || '';
        document.getElementById('edit-jenis-kelamin').value = data.jenis_kelamin;

        const editHpht = document.getElementById('edit-hpht');
        if (editHpht) editHpht.value = data.hpht || '';
        const editLila = document.getElementById('edit-lila');
        if (editLila) editLila.value = data.lila || '';

        const editNamaAnak = document.getElementById('edit-nama-anak');
        if (editNamaAnak) editNamaAnak.value = data.nama_anak || '';
        const editNikAnak = document.getElementById('edit-nik-anak');
        if (editNikAnak) {
            editNikAnak.value = data.nik_anak || '';
            updateNikCounter(editNikAnak, 'edit-nik-anak-counter');
        }
        const editTglAnak = document.getElementById('edit-tanggal-lahir-anak');
        if (editTglAnak) editTglAnak.value = data.tanggal_lahir_anak || '';
        const editLilaAnak = document.getElementById('edit-lila-anak');
        if (editLilaAnak) editLilaAnak.value = data.lila_anak || '';

        const editMasterIbu = document.getElementById('edit-master-ibu-companion');
        const hasOriginalMother = !!(data.nama_ibu || data.nik_ibu || data.tanggal_lahir_ibu);
        if (editMasterIbu) {
            editMasterIbu.value = '';
            editMasterIbu._mbgSelectedData = null;
            editMasterIbu.dataset.mbgMasterApplied = '';
            editMasterIbu._mbgOriginalMother = {
                nama: data.nama_ibu || '',
                nik: data.nik_ibu || '',
                tgl: data.tanggal_lahir_ibu || ''
            };
        }
        const editCancelBtn = document.getElementById('edit-master-ibu-companion-cancel-btn');
        if (editCancelBtn) {
            editCancelBtn.innerHTML = '<i class="bi bi-x-circle me-1"></i>' + (hasOriginalMother ? 'Batal &amp; Kembalikan' : 'Batal pakai Master');
        }
        toggleMasterCancelButton('edit-master-ibu-companion-cancel-btn', false);
        clearElContent('edit-nik-ibu-master-hint');
        const editNamaIbu = document.getElementById('edit-nama-ibu');
        if (editNamaIbu) editNamaIbu.value = data.nama_ibu || '';
        const editTglIbu = document.getElementById('edit-tanggal-lahir-ibu');
        if (editTglIbu) editTglIbu.value = data.tanggal_lahir_ibu || '';
        const editNikIbu = document.getElementById('edit-nik-ibu');
        if (editNikIbu) {
            editNikIbu.value = data.nik_ibu || '';
            updateNikCounter(editNikIbu, 'edit-nik-ibu-counter');
        }

        @foreach ($kolomList as $kolom)
            const field{{ $kolom->id }} = document.getElementById('edit-kolom-{{ $kolom->id }}');
            if (field{{ $kolom->id }}) {
                field{{ $kolom->id }}.value = (data.kolom && data.kolom[{{ $kolom->id }}]) ? data.kolom[{{ $kolom->id }}] : '';
            }
        @endforeach

        openModal('modal-edit');
        validatePenerimaHints('edit');
        validateMotherNikHint('edit');
        validateHphtHint('edit');
    }
</script>
@endpush
