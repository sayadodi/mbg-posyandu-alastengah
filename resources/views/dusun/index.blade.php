@extends('layouts.app')

@section('title', 'Kelola Dusun')

@section('content')
    <div class="d-flex flex-wrap flex-stack mb-6 gap-3">
        <div class="d-flex flex-column">
            <h1 class="fw-bold fs-2 mb-1">Daftar Dusun / Posyandu</h1>
            <span class="text-muted fw-semibold fs-7">Tambah atau kelola wilayah dusun penerima MBG</span>
        </div>
        <button type="button" class="btn btn-primary" onclick="openDusunModal('modal-dusun-tambah')">
            <i class="bi bi-plus-lg fs-3 me-1"></i>
            Tambah Dusun
        </button>
    </div>

    @include('partials.alerts')

    <div class="card card-flush">
        <div class="card-body pt-0">
            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-6 gy-4 mb-0">
                    <thead>
                        <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                            <th class="w-60px">No</th>
                            <th class="min-w-150px">Nama Dusun</th>
                            <th class="min-w-200px">Keterangan</th>
                            <th>Jumlah Penerima</th>
                            <th class="w-120px text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-700 fw-semibold">
                        @forelse ($dusunList as $idx => $dusun)
                            @php
                                $payload = [
                                    'id' => $dusun->id,
                                    'nama' => $dusun->nama,
                                    'keterangan' => $dusun->keterangan,
                                ];
                            @endphp
                            <tr>
                                <td class="text-muted">{{ $idx + 1 }}</td>
                                <td class="text-gray-900 fw-bold">{{ $dusun->nama }}</td>
                                <td>{{ $dusun->keterangan ?? '-' }}</td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <span class="badge badge-light-primary fw-semibold">
                                            {{ $dusun->penerima_count }} penerima
                                        </span>
                                        @if (($dusun->master_ibu_count ?? 0) > 0)
                                            <span class="badge badge-light-info fw-semibold">
                                                {{ $dusun->master_ibu_count }} master ibu
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex align-items-center gap-2">
                                        <button type="button"
                                                class="btn btn-sm btn-icon btn-light btn-active-light-primary"
                                                title="Edit"
                                                onclick='openEditDusun(@json($payload))'>
                                            <i class="bi bi-pencil fs-5"></i>
                                        </button>
                                        @if ($dusun->penerima_count > 0 || ($dusun->master_ibu_count ?? 0) > 0)
                                            <button type="button"
                                                    class="btn btn-sm btn-icon btn-light text-muted"
                                                    disabled
                                                    title="Diproteksi: dusun masih memiliki data penerima / arsip Master Ibu">
                                                <i class="bi bi-lock fs-5"></i>
                                            </button>
                                        @else
                                            <button type="button"
                                                    class="btn btn-sm btn-icon btn-light-danger btn-active-danger"
                                                    title="Hapus"
                                                    onclick='openDeleteDusun(@json(route("dusun.destroy", $dusun->id)), @json($dusun->nama))'>
                                                <i class="bi bi-trash fs-5"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-12">
                                    <div class="d-flex flex-column align-items-center gap-3">
                                        <i class="bi bi-house-door fs-2x text-muted"></i>
                                        <div class="text-muted fw-semibold">Belum ada data dusun.</div>
                                        <button type="button" class="btn btn-sm btn-primary" onclick="openDusunModal('modal-dusun-tambah')">
                                            <i class="bi bi-plus-lg me-1"></i>Tambah Dusun
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Modal Tambah Dusun --}}
    <div id="modal-dusun-tambah" class="mbg-modal-backdrop" onclick="if (event.target === this) closeDusunModal('modal-dusun-tambah')">
        <div class="card mbg-modal-dialog mbg-modal-sm">
            <div class="card-header">
                <h3 class="card-title fw-bold">Tambah Dusun Baru</h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeDusunModal('modal-dusun-tambah')">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('dusun.store') }}">
                @csrf
                <div class="card-body p-6 d-flex flex-column gap-4">
                    <div>
                        <label class="form-label fw-semibold required">Nama Dusun</label>
                        <input type="text" name="nama" class="form-control" required placeholder="Contoh: Karangsari">
                    </div>
                    <div>
                        <label class="form-label fw-semibold">Keterangan</label>
                        <textarea name="keterangan" rows="3" class="form-control" placeholder="Catatan wilayah/posyandu (opsional)"></textarea>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2 p-4">
                    <button type="button" class="btn btn-light" onclick="closeDusunModal('modal-dusun-tambah')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Dusun --}}
    <div id="modal-dusun-edit" class="mbg-modal-backdrop" onclick="if (event.target === this) closeDusunModal('modal-dusun-edit')">
        <div class="card mbg-modal-dialog mbg-modal-sm">
            <div class="card-header">
                <h3 class="card-title fw-bold">Edit Dusun</h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeDusunModal('modal-dusun-edit')">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>
            <form id="form-dusun-edit" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="card-body p-6 d-flex flex-column gap-4">
                    <div>
                        <label class="form-label fw-semibold required">Nama Dusun</label>
                        <input type="text" name="nama" id="edit-dusun-nama" class="form-control" required>
                    </div>
                    <div>
                        <label class="form-label fw-semibold">Keterangan</label>
                        <textarea name="keterangan" id="edit-dusun-keterangan" rows="3" class="form-control"></textarea>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2 p-4">
                    <button type="button" class="btn btn-light" onclick="closeDusunModal('modal-dusun-edit')">Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus Dusun --}}
    <div id="modal-dusun-hapus" class="mbg-modal-backdrop" onclick="if (event.target === this) closeDusunModal('modal-dusun-hapus')">
        <div class="card mbg-modal-dialog mbg-modal-sm">
            <div class="card-header">
                <h3 class="card-title fw-bold text-danger">Hapus Dusun</h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeDusunModal('modal-dusun-hapus')">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>
            <form id="form-dusun-hapus" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="card-body p-6">
                    <p class="mb-0 text-gray-700 fw-semibold">
                        Yakin ingin menghapus dusun <strong id="hapus-dusun-nama" class="text-gray-900"></strong>?
                    </p>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2 p-4">
                    <button type="button" class="btn btn-light" onclick="closeDusunModal('modal-dusun-hapus')">Batal</button>
                    <button type="submit" class="btn btn-danger">Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openDusunModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('is-open');
    }

    function closeDusunModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('is-open');
    }

    function openEditDusun(data) {
        document.getElementById('form-dusun-edit').action = "{{ url('/dusun') }}/" + data.id;
        document.getElementById('edit-dusun-nama').value = data.nama;
        document.getElementById('edit-dusun-keterangan').value = data.keterangan || '';
        openDusunModal('modal-dusun-edit');
    }

    function openDeleteDusun(actionUrl, nama) {
        document.getElementById('form-dusun-hapus').action = actionUrl;
        document.getElementById('hapus-dusun-nama').textContent = nama;
        openDusunModal('modal-dusun-hapus');
    }
</script>
@endpush
