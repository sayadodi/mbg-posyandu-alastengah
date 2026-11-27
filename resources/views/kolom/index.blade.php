@extends('layouts.app')

@section('title', 'Kolom Dinamis')

@section('content')
    <div class="d-flex flex-wrap flex-stack mb-6 gap-3">
        <div class="d-flex flex-column">
            <h1 class="fw-bold fs-2 mb-1">Pengaturan Kolom Dinamis</h1>
            <span class="text-muted fw-semibold fs-7">Tambah, ubah, atau hapus kolom tambahan per kategori penerima MBG</span>
        </div>
        <button type="button" class="btn btn-primary" onclick="openKolomModal('modal-kolom-tambah')">
            <i class="bi bi-plus-lg fs-3 me-1"></i>
            Tambah Kolom
        </button>
    </div>

    @include('partials.alerts')

    <div class="card card-flush">
        <div class="card-header pt-5 pb-4 flex-wrap gap-3">
            <form method="GET" action="{{ route('kolom.index') }}" class="d-flex flex-wrap align-items-center gap-3 w-100">
                <select name="kategori_id" class="form-select w-auto" onchange="this.form.requestSubmit()">
                    <option value="">Semua Kategori</option>
                    <option value="global" @selected($filterKategori === 'global')>Global (Semua Kategori)</option>
                    @foreach ($kategoriList as $kat)
                        <option value="{{ $kat->id }}" @selected((string) $filterKategori === (string) $kat->id)>
                            {{ $kat->nama }}
                        </option>
                    @endforeach
                </select>

                @if ($filterKategori !== null && $filterKategori !== '')
                    <a href="{{ route('kolom.index') }}" class="btn btn-light">Reset</a>
                @endif
            </form>
        </div>

        <div class="card-body pt-0">
            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-6 gy-4 mb-0">
                    <thead>
                        <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                            <th class="w-60px">Urutan</th>
                            <th class="min-w-150px">Nama Kolom</th>
                            <th>Kategori</th>
                            <th>Tipe Data</th>
                            <th>Status</th>
                            <th class="w-120px text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-700 fw-semibold">
                        @forelse ($kolomList as $kolom)
                            @php
                                $payload = [
                                    'id' => $kolom->id,
                                    'kategori_id' => $kolom->kategori_id ?? '',
                                    'nama_kolom' => $kolom->nama_kolom,
                                    'tipe_data' => $kolom->tipe_data,
                                    'opsi' => $kolom->opsi,
                                    'wajib' => $kolom->wajib,
                                    'urutan' => $kolom->urutan,
                                ];
                            @endphp
                            <tr>
                                <td class="text-muted">{{ $kolom->urutan }}</td>
                                <td class="text-gray-900 fw-bold">{{ $kolom->nama_kolom }}</td>
                                <td>
                                    @if ($kolom->kategori)
                                        <span class="badge badge-light-primary fw-semibold">
                                            {{ $kolom->kategori->nama }}
                                        </span>
                                    @else
                                        <span class="badge badge-light-info fw-semibold">Global (Semua)</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="text-uppercase fs-7 fw-bold text-muted">{{ $kolom->tipe_data }}</span>
                                    @if ($kolom->tipe_data === 'select' && $kolom->opsi)
                                        <div class="fs-8 text-muted">Opsi: {{ $kolom->opsi }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if ($kolom->wajib)
                                        <span class="badge badge-light-warning fw-semibold">Wajib</span>
                                    @else
                                        <span class="badge badge-light fw-semibold">Opsional</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex align-items-center gap-2">
                                        <button type="button"
                                                class="btn btn-sm btn-icon btn-light btn-active-light-primary"
                                                title="Edit"
                                                onclick='openEditKolom(@json($payload))'>
                                            <i class="bi bi-pencil fs-5"></i>
                                        </button>
                                        <button type="button"
                                                class="btn btn-sm btn-icon btn-light-danger btn-active-danger"
                                                title="Hapus"
                                                onclick='openDeleteKolom(@json(route("kolom.destroy", $kolom->id)), @json($kolom->nama_kolom))'>
                                            <i class="bi bi-trash fs-5"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-12">
                                    <div class="d-flex flex-column align-items-center gap-3">
                                        <i class="bi bi-sliders fs-2x text-muted"></i>
                                        <div class="text-muted fw-semibold">
                                            {{ request('kategori_id') ? 'Belum ada kolom dinamis pada kategori ini.' : 'Belum ada kolom dinamis.' }}
                                        </div>
                                        @if (request('kategori_id'))
                                            <a href="{{ route('kolom.index') }}" class="btn btn-sm btn-light-primary">Lihat Semua Kategori</a>
                                        @else
                                            <button type="button" class="btn btn-sm btn-primary" onclick="openKolomModal('modal-kolom-tambah')">
                                                <i class="bi bi-plus-lg me-1"></i>Tambah Kolom
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Modal Tambah Kolom --}}
    <div id="modal-kolom-tambah" class="mbg-modal-backdrop" onclick="if (event.target === this) closeKolomModal('modal-kolom-tambah')">
        <div class="card mbg-modal-dialog mbg-modal-sm">
            <div class="card-header">
                <h3 class="card-title fw-bold">Tambah Kolom Dinamis</h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeKolomModal('modal-kolom-tambah')">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('kolom.store') }}">
                @csrf
                <div class="card-body p-6 d-flex flex-column gap-4">
                    <div>
                        <label class="form-label fw-semibold">Berlaku Untuk Kategori</label>
                        <select name="kategori_id" class="form-select">
                            <option value="">Global (Semua Kategori)</option>
                            @foreach ($kategoriList as $kat)
                                <option value="{{ $kat->id }}">{{ $kat->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label fw-semibold required">Nama Kolom</label>
                        <input type="text" name="nama_kolom" class="form-control" required placeholder="Contoh: Berat Badan (kg)">
                    </div>
                    <div class="row g-4">
                        <div class="col-6">
                            <label class="form-label fw-semibold required">Tipe Data</label>
                            <select name="tipe_data" id="tambah-tipe-data" class="form-select" onchange="toggleOpsi('tambah')" required>
                                <option value="text">Teks</option>
                                <option value="number">Angka</option>
                                <option value="date">Tanggal</option>
                                <option value="select">Pilihan (Select)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Urutan</label>
                            <input type="number" name="urutan" value="1" min="0" class="form-control">
                        </div>
                    </div>
                    <div id="tambah-opsi-wrap" class="d-none">
                        <label class="form-label fw-semibold required">Opsi Pilihan (pisahkan dengan koma)</label>
                        <input type="text" name="opsi" class="form-control" placeholder="Contoh: Baik, Kurang, Stunting">
                    </div>
                    <label class="form-check form-check-custom form-check-solid d-flex align-items-center gap-2">
                        <input type="checkbox" name="wajib" value="1" class="form-check-input">
                        <span class="form-check-label fw-semibold">Wajib diisi</span>
                    </label>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2 p-4">
                    <button type="button" class="btn btn-light" onclick="closeKolomModal('modal-kolom-tambah')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Kolom --}}
    <div id="modal-kolom-edit" class="mbg-modal-backdrop" onclick="if (event.target === this) closeKolomModal('modal-kolom-edit')">
        <div class="card mbg-modal-dialog mbg-modal-sm">
            <div class="card-header">
                <h3 class="card-title fw-bold">Edit Kolom Dinamis</h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeKolomModal('modal-kolom-edit')">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>
            <form id="form-kolom-edit" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="card-body p-6 d-flex flex-column gap-4">
                    <div>
                        <label class="form-label fw-semibold">Berlaku Untuk Kategori</label>
                        <select name="kategori_id" id="edit-kolom-kategori" class="form-select">
                            <option value="">Global (Semua Kategori)</option>
                            @foreach ($kategoriList as $kat)
                                <option value="{{ $kat->id }}">{{ $kat->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label fw-semibold required">Nama Kolom</label>
                        <input type="text" name="nama_kolom" id="edit-kolom-nama" class="form-control" required>
                    </div>
                    <div class="row g-4">
                        <div class="col-6">
                            <label class="form-label fw-semibold required">Tipe Data</label>
                            <select name="tipe_data" id="edit-tipe-data" class="form-select" onchange="toggleOpsi('edit')" required>
                                <option value="text">Teks</option>
                                <option value="number">Angka</option>
                                <option value="date">Tanggal</option>
                                <option value="select">Pilihan (Select)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Urutan</label>
                            <input type="number" name="urutan" id="edit-kolom-urutan" min="0" class="form-control">
                        </div>
                    </div>
                    <div id="edit-opsi-wrap" class="d-none">
                        <label class="form-label fw-semibold required">Opsi Pilihan (pisahkan dengan koma)</label>
                        <input type="text" name="opsi" id="edit-kolom-opsi" class="form-control">
                    </div>
                    <label class="form-check form-check-custom form-check-solid d-flex align-items-center gap-2">
                        <input type="checkbox" name="wajib" id="edit-kolom-wajib" value="1" class="form-check-input">
                        <span class="form-check-label fw-semibold">Wajib diisi</span>
                    </label>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2 p-4">
                    <button type="button" class="btn btn-light" onclick="closeKolomModal('modal-kolom-edit')">Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus Kolom --}}
    <div id="modal-kolom-hapus" class="mbg-modal-backdrop" onclick="if (event.target === this) closeKolomModal('modal-kolom-hapus')">
        <div class="card mbg-modal-dialog mbg-modal-sm">
            <div class="card-header">
                <h3 class="card-title fw-bold text-danger">Hapus Kolom Dinamis</h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeKolomModal('modal-kolom-hapus')">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>
            <form id="form-kolom-hapus" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="card-body p-6">
                    <p class="mb-0 text-gray-700 fw-semibold">
                        Yakin ingin menghapus kolom <strong id="hapus-kolom-nama" class="text-gray-900"></strong>?
                        Semua nilai data kolom ini akan ikut terhapus.
                    </p>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2 p-4">
                    <button type="button" class="btn btn-light" onclick="closeKolomModal('modal-kolom-hapus')">Batal</button>
                    <button type="submit" class="btn btn-danger">Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openKolomModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('is-open');
        if (window.mbgSyncFormWidgets) window.mbgSyncFormWidgets(el);
    }

    function closeKolomModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('is-open');
    }

    function toggleOpsi(prefix) {
        const select = document.getElementById(prefix + '-tipe-data');
        const wrap = document.getElementById(prefix + '-opsi-wrap');
        if (!select || !wrap) return;

        if (select.value === 'select') {
            wrap.classList.remove('d-none');
        } else {
            wrap.classList.add('d-none');
        }
    }

    function openEditKolom(data) {
        document.getElementById('form-kolom-edit').action = "{{ url('/kolom') }}/" + data.id;
        document.getElementById('edit-kolom-kategori').value = data.kategori_id ?? '';
        document.getElementById('edit-kolom-nama').value = data.nama_kolom;
        document.getElementById('edit-tipe-data').value = data.tipe_data;
        document.getElementById('edit-kolom-urutan').value = data.urutan ?? 0;
        document.getElementById('edit-kolom-opsi').value = data.opsi || '';
        document.getElementById('edit-kolom-wajib').checked = !!data.wajib;
        toggleOpsi('edit');
        openKolomModal('modal-kolom-edit');
    }

    function openDeleteKolom(actionUrl, nama) {
        document.getElementById('form-kolom-hapus').action = actionUrl;
        document.getElementById('hapus-kolom-nama').textContent = nama;
        openKolomModal('modal-kolom-hapus');
    }
</script>
@endpush
