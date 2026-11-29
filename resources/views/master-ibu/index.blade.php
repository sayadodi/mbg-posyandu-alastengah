@extends('layouts.app')

@section('title', 'Master Ibu')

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
            <h1 class="fw-bold fs-2 mb-1">Master Data Ibu</h1>
            <span class="text-muted fw-semibold fs-7">
                Arsip permanen identitas ibu (NIK, Nama, Tanggal Lahir) untuk siklus berulang Bumil &rarr; Busui &rarr; Batita &rarr; Balita
                @unless ($isSuperAdmin)
                    &bull; <strong class="text-gray-800">{{ $petugasDusunLabel }}</strong>
                @endunless
            </span>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <form method="POST" action="{{ route('master-ibu.sync') }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-light-primary">
                    <i class="bi bi-arrow-repeat fs-4 me-1"></i>
                    Sinkronkan dari Penerima
                </button>
            </form>
            <button type="button" class="btn btn-primary" onclick="openIbuModal('modal-ibu-tambah')">
                <i class="bi bi-plus-lg fs-3 me-1"></i>
                Tambah Master Ibu
            </button>
        </div>
    </div>

    @include('partials.alerts')

    <div class="card card-flush">
        <div class="card-header pt-5 pb-4">
            <form method="GET" action="{{ route('master-ibu.index') }}" class="d-flex flex-wrap align-items-center gap-3 w-100">
                <input type="search"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="Cari nama atau NIK ibu..."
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

                <select name="per_page" class="form-select w-auto" title="Jumlah baris per halaman">
                    @foreach ([15, 30, 50, 100] as $pp)
                        <option value="{{ $pp }}" @selected(($perPage ?? 15) === $pp)>{{ $pp }} / hal</option>
                    @endforeach
                </select>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search fs-4 me-1"></i>
                    Cari
                </button>

                @if (request()->hasAny(['q', 'dusun_id', 'per_page']))
                    <a href="{{ route('master-ibu.index') }}" class="btn btn-light">Reset</a>
                @endif

                <span class="ms-auto text-muted fw-semibold fs-7">
                    Total: <strong class="text-gray-800">{{ $masterIbuList->total() }}</strong> ibu
                </span>
            </form>
        </div>

        <div class="card-body pt-0">
            {{-- Tampilan Tabel Desktop --}}
            <div class="table-responsive d-none d-md-block">
                <table class="table align-middle table-row-dashed fs-6 gy-4 mb-0">
                    <thead>
                        <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                            <th class="w-50px">No</th>
                            <th class="min-w-150px">NIK Ibu</th>
                            <th class="min-w-175px">Nama Ibu</th>
                            <th>Dusun</th>
                            <th class="min-w-125px">Tanggal Lahir</th>
                            <th class="min-w-150px">Status di Penerima</th>
                            <th class="w-100px text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-700 fw-semibold">
                        @forelse ($masterIbuList as $idx => $ibu)
                            @php
                                $activeRow = $activeAsRecipient->get($ibu->nik);
                                $connectedChildren = $childrenByMother->get($ibu->nik, collect());
                                $nikMismatch = $ibu->hasInvalidNik();
                                $isConnected = $activeRow !== null || $connectedChildren->isNotEmpty();
                                $deleteProtected = $isConnected && ! $nikMismatch;
                                $payload = [
                                    'id' => $ibu->id,
                                    'dusun_id' => $ibu->dusun_id,
                                    'nik' => $ibu->nik,
                                    'nama' => $ibu->nama,
                                    'tanggal_lahir' => $ibu->tanggal_lahir?->format('Y-m-d'),
                                ];
                                $umurLabel = \App\Models\Penerima::formatAgeWithMonths($ibu->tanggal_lahir, false);
                            @endphp
                            <tr>
                                <td class="text-muted">{{ $masterIbuList->firstItem() + $idx }}</td>
                                <td class="font-monospace fs-7">
                                    <div class="{{ $nikMismatch ? 'text-danger fw-bold' : '' }}">{{ $ibu->nik }}</div>
                                    @if ($nikMismatch)
                                        <span class="badge badge-light-danger fs-9 fw-semibold mt-1">NIK ≠ Tgl Lahir</span>
                                    @endif
                                </td>
                                <td class="text-gray-900 fw-bold">{{ $ibu->nama }}</td>
                                <td>{{ $ibu->dusun?->nama ?? '-' }}</td>
                                <td>
                                    @if ($ibu->tanggal_lahir)
                                        <div>{{ $ibu->tanggal_lahir->format('d/m/Y') }}</div>
                                        @if ($umurLabel)
                                            <div class="text-muted fs-8">{{ $umurLabel }}</div>
                                        @endif
                                    @else
                                        <span class="badge badge-light-warning fs-9 fw-semibold">Tgl Lahir belum diisi</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        @if ($activeRow)
                                            <div>
                                                <a href="{{ route('penerima.index', ['kategori' => $activeRow->kategori->kode, 'q' => $activeRow->nik]) }}"
                                                   class="badge badge-light-success fw-semibold fs-8 text-decoration-none">
                                                    Aktif: {{ $activeRow->kategori?->nama }}
                                                </a>
                                                @if ($activeRow->kategori?->kode === 'busui' && $activeRow->nama_anak)
                                                    <div class="text-muted fs-8 mt-1">
                                                        Anak: <span class="text-gray-800 fw-semibold">{{ $activeRow->nama_anak }}</span>
                                                    </div>
                                                @endif
                                            </div>
                                        @endif
                                        @if ($connectedChildren->isNotEmpty())
                                            <div>
                                                <span class="badge badge-light-info fw-semibold fs-8">
                                                    Ibu dari {{ $connectedChildren->count() }} anak
                                                </span>
                                                <div class="d-flex flex-column gap-1 mt-1">
                                                    @foreach ($connectedChildren as $child)
                                                        <a href="{{ route('penerima.index', ['kategori' => $child->kategori->kode, 'q' => $child->nik]) }}"
                                                           class="fs-8 text-gray-800 text-hover-primary fw-semibold text-decoration-none">
                                                            &bull; {{ $child->nama }}
                                                            <span class="text-muted">({{ $child->kategori?->nama }})</span>
                                                        </a>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                        @if (! $activeRow && $connectedChildren->isEmpty())
                                            <div>
                                                <span class="badge badge-light fw-semibold fs-8 text-muted">
                                                    Arsip (siap dipakai ulang)
                                                </span>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex align-items-center gap-2">
                                        <button type="button"
                                                class="btn btn-sm btn-icon btn-light btn-active-light-primary"
                                                title="Edit"
                                                onclick='openEditIbu(@json($payload))'>
                                            <i class="bi bi-pencil fs-5"></i>
                                        </button>
                                        @if ($deleteProtected)
                                            <button type="button"
                                                    class="btn btn-sm btn-icon btn-light text-muted"
                                                    disabled
                                                    title="Diproteksi: masih terhubung ke data penerima aktif">
                                                <i class="bi bi-lock fs-5"></i>
                                            </button>
                                        @else
                                            <button type="button"
                                                    class="btn btn-sm btn-icon btn-light-danger btn-active-danger"
                                                    title="{{ $isConnected && $nikMismatch ? 'Hapus (diizinkan karena NIK tidak sesuai)' : 'Hapus' }}"
                                                    onclick='openDeleteIbu(@json(route("master-ibu.destroy", $ibu->id)), @json($ibu->nama))'>
                                                <i class="bi bi-trash fs-5"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-12">
                                    <div class="d-flex flex-column align-items-center gap-3">
                                        <i class="bi bi-person-vcard fs-2x text-muted"></i>
                                        <div class="text-muted fw-semibold">
                                            {{ request()->hasAny(['q', 'dusun_id']) ? 'Tidak ada Master Ibu yang sesuai filter.' : 'Belum ada data di Master Ibu. Klik "Sinkronkan dari Penerima" untuk menarik data ibu yang sudah ada.' }}
                                        </div>
                                        @unless (request()->hasAny(['q', 'dusun_id']))
                                            <form method="POST" action="{{ route('master-ibu.sync') }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-primary">
                                                    <i class="bi bi-arrow-repeat me-1"></i>Sinkronkan dari Penerima
                                                </button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Tampilan Kartu Mobile --}}
            <div class="d-md-none d-flex flex-wrap align-items-center gap-3 mb-2 fs-8 fw-semibold text-muted">
                <span><span class="bullet bullet-dot bg-success me-1"></span>Lengkap</span>
                <span><span class="bullet bullet-dot bg-warning me-1"></span>Tgl Lahir kosong</span>
                <span><span class="bullet bullet-dot bg-danger me-1"></span>NIK tidak sesuai</span>
            </div>
            <div class="d-md-none d-flex flex-column gap-3 mbg-mobile-card-list">
                @forelse ($masterIbuList as $idx => $ibu)
                    @php
                        $activeRow = $activeAsRecipient->get($ibu->nik);
                        $connectedChildren = $childrenByMother->get($ibu->nik, collect());
                        $nikMismatch = $ibu->hasInvalidNik();
                        $isConnected = $activeRow !== null || $connectedChildren->isNotEmpty();
                        $deleteProtected = $isConnected && ! $nikMismatch;
                        $ibuCardState = $nikMismatch ? 'is-danger' : (! $ibu->tanggal_lahir ? 'is-warning' : 'is-success');
                        $payload = [
                            'id' => $ibu->id,
                            'dusun_id' => $ibu->dusun_id,
                            'nik' => $ibu->nik,
                            'nama' => $ibu->nama,
                            'tanggal_lahir' => $ibu->tanggal_lahir?->format('Y-m-d'),
                        ];
                    @endphp
                    <div class="mbg-mobile-card {{ $ibuCardState }}">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div class="min-w-0">
                                <div class="text-muted fs-8 fw-bold">#{{ $masterIbuList->firstItem() + $idx }}</div>
                                <div class="text-gray-900 fw-bold fs-5 text-break">{{ $ibu->nama }}</div>
                                <div class="font-monospace text-muted fs-7">{{ $ibu->nik }}</div>
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                <button type="button"
                                        class="btn btn-sm btn-icon btn-light btn-active-light-primary"
                                        title="Edit"
                                        onclick='openEditIbu(@json($payload))'>
                                    <i class="bi bi-pencil fs-5"></i>
                                </button>
                                @if ($deleteProtected)
                                    <button type="button"
                                            class="btn btn-sm btn-icon btn-light text-muted"
                                            disabled
                                            title="Diproteksi: masih terhubung ke data penerima aktif">
                                        <i class="bi bi-lock fs-5"></i>
                                    </button>
                                @else
                                    <button type="button"
                                            class="btn btn-sm btn-icon btn-light-danger btn-active-danger"
                                            title="{{ $isConnected && $nikMismatch ? 'Hapus (diizinkan karena NIK tidak sesuai)' : 'Hapus' }}"
                                            onclick='openDeleteIbu(@json(route("master-ibu.destroy", $ibu->id)), @json($ibu->nama))'>
                                        <i class="bi bi-trash fs-5"></i>
                                    </button>
                                @endif
                            </div>
                        </div>
                        <div class="separator separator-dashed my-3"></div>
                        <div class="row g-2 fs-7">
                            <div class="col-6">
                                <div class="text-muted fs-8">Dusun</div>
                                <div class="fw-semibold text-gray-800">{{ $ibu->dusun?->nama ?? '-' }}</div>
                            </div>
                            <div class="col-6">
                                <div class="text-muted fs-8">Tanggal Lahir</div>
                                <div class="fw-semibold text-gray-800">{{ $ibu->tanggal_lahir?->format('d/m/Y') ?? 'Belum diisi' }}</div>
                            </div>
                            <div class="col-12 mt-2 d-flex flex-column gap-1">
                                @if ($activeRow)
                                    <div>
                                        <a href="{{ route('penerima.index', ['kategori' => $activeRow->kategori->kode, 'q' => $activeRow->nik]) }}"
                                           class="badge badge-light-success fw-semibold fs-8 text-decoration-none">
                                            Aktif: {{ $activeRow->kategori?->nama }}
                                        </a>
                                        @if ($activeRow->kategori?->kode === 'busui' && $activeRow->nama_anak)
                                            <div class="text-muted fs-8 mt-1">
                                                Anak: <span class="text-gray-800 fw-semibold">{{ $activeRow->nama_anak }}</span>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                                @if ($connectedChildren->isNotEmpty())
                                    <div>
                                        <span class="badge badge-light-info fw-semibold fs-8">
                                            Ibu dari {{ $connectedChildren->count() }} anak
                                        </span>
                                        <div class="d-flex flex-column gap-1 mt-1">
                                            @foreach ($connectedChildren as $child)
                                                <a href="{{ route('penerima.index', ['kategori' => $child->kategori->kode, 'q' => $child->nik]) }}"
                                                   class="fs-8 text-gray-800 text-hover-primary fw-semibold text-decoration-none">
                                                    &bull; {{ $child->nama }}
                                                    <span class="text-muted">({{ $child->kategori?->nama }})</span>
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                                @if (! $activeRow && $connectedChildren->isEmpty())
                                    <div>
                                        <span class="badge badge-light fw-semibold fs-8 text-muted">Arsip (siap dipakai ulang)</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-10 border rounded">
                        <div class="text-muted fw-semibold mb-3">Belum ada data di Master Ibu.</div>
                        <form method="POST" action="{{ route('master-ibu.sync') }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-primary">
                                <i class="bi bi-arrow-repeat me-1"></i>Sinkronkan dari Penerima
                            </button>
                        </form>
                    </div>
                @endforelse
            </div>
        </div>

        @if ($masterIbuList->hasPages())
            <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="text-muted fw-semibold fs-7">
                    Menampilkan {{ $masterIbuList->firstItem() }}–{{ $masterIbuList->lastItem() }} dari {{ $masterIbuList->total() }} data
                </div>
                <div>
                    {{ $masterIbuList->links('partials.pagination') }}
                </div>
            </div>
        @endif
    </div>

    {{-- Modal Tambah Master Ibu --}}
    <div id="modal-ibu-tambah" class="mbg-modal-backdrop" onclick="if (event.target === this) closeIbuModal('modal-ibu-tambah')">
        <div class="card mbg-modal-dialog mbg-modal-sm">
            <div class="card-header">
                <h3 class="card-title fw-bold">Tambah Master Ibu</h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeIbuModal('modal-ibu-tambah')">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('master-ibu.store') }}" onsubmit="return checkIbuNikBeforeSubmit(event, this, 'ibu-tambah')">
                @csrf
                <div class="card-body p-6 d-flex flex-column gap-4">
                    <div>
                        <label class="form-label fw-semibold required">Dusun</label>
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
                        <label class="form-label fw-semibold required">Nama Ibu</label>
                        <input type="text" name="nama" class="form-control" required placeholder="Nama lengkap ibu">
                    </div>
                    <div>
                        <label class="form-label fw-semibold">Tanggal Lahir Ibu</label>
                        <input type="date" name="tanggal_lahir" id="ibu-tambah-tgl" max="{{ now()->format('Y-m-d') }}" onchange="validateIbuNikHint('ibu-tambah')" class="form-control">
                        <div id="ibu-tambah-age-hint" class="fs-8 mt-1"></div>
                    </div>
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-semibold required mb-0">NIK Ibu (16 Digit)</label>
                            <span id="ibu-tambah-nik-counter" class="badge badge-light fw-semibold fs-8">0 / 16</span>
                        </div>
                        <input type="text" name="nik" id="ibu-tambah-nik" inputmode="numeric" maxlength="16" minlength="16" pattern="[0-9]{16}" oninput="handleIbuNikInput(this, 'ibu-tambah-nik-counter', 'ibu-tambah')" class="form-control" required placeholder="16 digit NIK ibu">
                        <div id="ibu-tambah-nik-hint" class="fs-8 mt-1"></div>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2 p-4">
                    <button type="button" class="btn btn-light" onclick="closeIbuModal('modal-ibu-tambah')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Master Ibu --}}
    <div id="modal-ibu-edit" class="mbg-modal-backdrop" onclick="if (event.target === this) closeIbuModal('modal-ibu-edit')">
        <div class="card mbg-modal-dialog mbg-modal-sm">
            <div class="card-header">
                <h3 class="card-title fw-bold">Edit Master Ibu</h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeIbuModal('modal-ibu-edit')">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>
            <form id="form-ibu-edit" method="POST" action="" onsubmit="return checkIbuNikBeforeSubmit(event, this, 'ibu-edit')">
                @csrf
                @method('PUT')
                <div class="card-body p-6 d-flex flex-column gap-4">
                    <div>
                        <label class="form-label fw-semibold required">Dusun</label>
                        @if ($isSuperAdmin)
                            <select name="dusun_id" id="ibu-edit-dusun" class="form-select" required>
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
                        <label class="form-label fw-semibold required">Nama Ibu</label>
                        <input type="text" name="nama" id="ibu-edit-nama" class="form-control" required>
                    </div>
                    <div>
                        <label class="form-label fw-semibold">Tanggal Lahir Ibu</label>
                        <input type="date" name="tanggal_lahir" id="ibu-edit-tgl" max="{{ now()->format('Y-m-d') }}" onchange="validateIbuNikHint('ibu-edit')" class="form-control">
                        <div id="ibu-edit-age-hint" class="fs-8 mt-1"></div>
                    </div>
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-semibold required mb-0">NIK Ibu (16 Digit)</label>
                            <span id="ibu-edit-nik-counter" class="badge badge-light fw-semibold fs-8">0 / 16</span>
                        </div>
                        <input type="text" name="nik" id="ibu-edit-nik" inputmode="numeric" maxlength="16" minlength="16" pattern="[0-9]{16}" oninput="handleIbuNikInput(this, 'ibu-edit-nik-counter', 'ibu-edit')" class="form-control" required>
                        <div id="ibu-edit-nik-hint" class="fs-8 mt-1"></div>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2 p-4">
                    <button type="button" class="btn btn-light" onclick="closeIbuModal('modal-ibu-edit')">Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus Master Ibu --}}
    <div id="modal-ibu-hapus" class="mbg-modal-backdrop" onclick="if (event.target === this) closeIbuModal('modal-ibu-hapus')">
        <div class="card mbg-modal-dialog mbg-modal-sm">
            <div class="card-header">
                <h3 class="card-title fw-bold text-danger">Hapus Master Ibu</h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeIbuModal('modal-ibu-hapus')">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>
            <form id="form-ibu-hapus" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="card-body p-6">
                    <p class="mb-0 text-gray-700 fw-semibold">
                        Yakin ingin menghapus data Master Ibu <strong id="hapus-ibu-nama" class="text-gray-900"></strong>?
                    </p>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2 p-4">
                    <button type="button" class="btn btn-light" onclick="closeIbuModal('modal-ibu-hapus')">Batal</button>
                    <button type="submit" class="btn btn-danger">Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Konfirmasi Peringatan NIK Tidak Sesuai --}}
    <div id="modal-ibu-nik-warning" class="mbg-modal-backdrop" style="z-index: 10050;" onclick="if (event.target === this) closeIbuModal('modal-ibu-nik-warning')">
        <div class="card mbg-modal-dialog mbg-modal-sm">
            <div class="card-header">
                <h3 class="card-title fw-bold text-warning">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>Peringatan NIK Tidak Sesuai
                </h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeIbuModal('modal-ibu-nik-warning')">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>
            <div class="card-body p-6 d-flex flex-column gap-3">
                <p id="ibu-nik-warning-text" class="mb-0 text-danger fw-semibold fs-7"></p>
                <div class="p-3 rounded bg-light-warning text-gray-800 fs-8 fw-semibold">
                    Data tetap bisa disimpan dan akan ditandai warna merah agar mudah diperiksa kembali nanti. Yakin ingin tetap menyimpan?
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end gap-2 p-4">
                <button type="button" class="btn btn-light" onclick="closeIbuModal('modal-ibu-nik-warning')">Perbaiki Dulu</button>
                <button type="button" class="btn btn-warning" onclick="confirmIbuNikWarningSubmit()">Tetap Simpan</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openIbuModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('is-open');
        if (window.mbgSyncFormWidgets) window.mbgSyncFormWidgets(el);
    }

    function closeIbuModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('is-open');
    }

    function updateIbuNikCounter(input, counterId) {
        const counter = document.getElementById(counterId);
        if (!input || !counter) return;
        const len = (input.value || '').length;
        counter.textContent = len + ' / 16';
        counter.classList.remove('badge-light', 'badge-light-warning', 'badge-light-success');
        if (len === 16) counter.classList.add('badge-light-success');
        else if (len > 0) counter.classList.add('badge-light-warning');
        else counter.classList.add('badge-light');
    }

    function validateIbuNikHint(prefix) {
        const nikEl = document.getElementById(prefix + '-nik');
        const dobEl = document.getElementById(prefix + '-tgl');
        const hintEl = document.getElementById(prefix + '-nik-hint');
        const ageHintEl = document.getElementById(prefix + '-age-hint');

        const nikVal = nikEl ? nikEl.value : '';
        if (nikVal.length === 16 && dobEl && !dobEl.value && window.mbgDateUtils) {
            const parsed = window.mbgDateUtils.parseDobFromNik(nikVal, 'mother');
            if (parsed) {
                window.mbgDateUtils.setDateInputValue(dobEl, parsed.iso);
            }
        }

        const dobVal = dobEl ? dobEl.value : '';

        if (ageHintEl) {
            if (dobVal && /^\d{4}-\d{2}-\d{2}$/.test(dobVal)) {
                const parts = dobVal.split('-').map(Number);
                const dob = new Date(parts[0], parts[1] - 1, parts[2]);
                const now = new Date();
                const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
                const age12YrCutoff = window.mbgDateUtils
                    ? window.mbgDateUtils.subtractMonthsDate(today, 144)
                    : new Date(today.getFullYear() - 12, today.getMonth(), today.getDate());
                const label = window.mbgDateUtils
                    ? window.mbgDateUtils.formatAgeLabel(dob, today, false)
                    : Math.max(0, today.getFullYear() - dob.getFullYear()) + ' thn';

                if (dob > age12YrCutoff) {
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
                hintEl.textContent = '✓ NIK Ibu cocok dengan Tanggal Lahir (Perempuan).';
            } else {
                hintEl.className = 'fs-8 mt-1 text-danger fw-semibold';
                hintEl.textContent = '⚠ Digit 7–12 NIK (' + actual + ') tidak sesuai Tanggal Lahir (seharusnya ' + expected + ').';
            }
            return;
        }
        hintEl.textContent = '';
    }

    function handleIbuNikInput(input, counterId, prefix) {
        input.value = input.value.replace(/\D/g, '').slice(0, 16);
        updateIbuNikCounter(input, counterId);
        validateIbuNikHint(prefix);
    }

    var mbgPendingIbuForm = null;

    function checkIbuNikBeforeSubmit(event, form, prefix) {
        if (form.dataset.nikConfirmed === '1') {
            form.dataset.nikConfirmed = '';
            return true;
        }

        const nikEl = document.getElementById(prefix + '-nik');
        const dobEl = document.getElementById(prefix + '-tgl');
        const textEl = document.getElementById('ibu-nik-warning-text');

        if (nikEl && nikEl.value.length === 16 && textEl) {
            let issue = null;
            if (dobEl && dobEl.value && /^\d{4}-\d{2}-\d{2}$/.test(dobEl.value)) {
                const parts = dobEl.value.split('-');
                const dd = String(parseInt(parts[2], 10) + 40).padStart(2, '0');
                const expected = dd + parts[1] + parts[0].slice(-2);
                const actual = nikEl.value.slice(6, 12);
                if (actual !== expected) {
                    issue = 'Digit ke-7 s/d 12 NIK Ibu (' + actual + ') tidak sesuai Tanggal Lahir Ibu (seharusnya ' + expected + ').';
                }
            } else {
                const ddNum = parseInt(nikEl.value.slice(6, 8), 10);
                if (ddNum >= 1 && ddNum <= 31) {
                    issue = 'Digit ke-7 s/d 8 NIK Ibu (' + nikEl.value.slice(6, 8) + ') menunjukkan Laki-laki (seharusnya 41–71 untuk Perempuan).';
                }
            }

            if (issue) {
                event.preventDefault();
                textEl.textContent = issue;
                mbgPendingIbuForm = form;
                openIbuModal('modal-ibu-nik-warning');
                return false;
            }
        }

        return true;
    }

    function confirmIbuNikWarningSubmit() {
        const form = mbgPendingIbuForm;
        mbgPendingIbuForm = null;
        closeIbuModal('modal-ibu-nik-warning');
        if (!form) return;
        delete form.dataset.mbgSubmitting;
        form.dataset.nikConfirmed = '1';
        form.submit();
    }

    function openEditIbu(data) {
        const form = document.getElementById('form-ibu-edit');
        if (!form) return;
        form.action = "{{ url('/master-ibu') }}/" + data.id;
        const dusunEl = document.getElementById('ibu-edit-dusun');
        if (dusunEl) dusunEl.value = data.dusun_id;
        document.getElementById('ibu-edit-nama').value = data.nama || '';
        document.getElementById('ibu-edit-tgl').value = data.tanggal_lahir || '';
        const nikEl = document.getElementById('ibu-edit-nik');
        nikEl.value = data.nik || '';
        updateIbuNikCounter(nikEl, 'ibu-edit-nik-counter');
        openIbuModal('modal-ibu-edit');
        validateIbuNikHint('ibu-edit');
    }

    function openDeleteIbu(actionUrl, nama) {
        const form = document.getElementById('form-ibu-hapus');
        const label = document.getElementById('hapus-ibu-nama');
        if (!form || !label) return;
        form.action = actionUrl;
        label.textContent = nama;
        openIbuModal('modal-ibu-hapus');
    }
</script>
@endpush
