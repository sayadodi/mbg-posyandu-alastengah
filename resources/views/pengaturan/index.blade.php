@extends('layouts.app')

@section('title', 'Pengaturan & Akun')

@section('content')
    <div class="d-flex flex-wrap flex-stack mb-6 gap-3">
        <div class="d-flex flex-column">
            <h1 class="fw-bold fs-2 mb-1">Pengaturan &amp; Manajemen Akun</h1>
            <span class="text-muted fw-semibold fs-7">Kelola profil Super Admin, kata sandi, dan akun Petugas per Dusun</span>
        </div>
    </div>

    @include('partials.alerts')

    <div class="row g-5 g-xl-7 mb-7">
        <div class="col-12 col-lg-6">
            <div class="card card-flush h-100">
                <div class="card-header pt-5">
                    <h3 class="card-title fw-bold">Profil Pengguna</h3>
                </div>
                <form method="POST" action="{{ route('pengaturan.profil') }}" class="d-flex flex-column flex-grow-1">
                    @csrf
                    @method('PUT')
                    <div class="card-body pt-3 d-flex flex-column gap-4">
                        <div>
                            <label class="form-label fw-semibold">Nama Lengkap</label>
                            <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                        </div>
                        <div>
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-end p-4">
                        <button type="submit" class="btn btn-primary">Simpan Profil</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card card-flush h-100">
                <div class="card-header pt-5">
                    <h3 class="card-title fw-bold">Ubah Kata Sandi</h3>
                </div>
                <form method="POST" action="{{ route('pengaturan.password') }}" class="d-flex flex-column flex-grow-1">
                    @csrf
                    @method('PUT')
                    <div class="card-body pt-3 d-flex flex-column gap-4">
                        <div>
                            <label class="form-label fw-semibold">Kata Sandi Saat Ini</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div>
                            <label class="form-label fw-semibold">Kata Sandi Baru</label>
                            <input type="password" name="password" minlength="8" class="form-control" required placeholder="Min. 8 karakter (huruf & angka)">
                        </div>
                        <div>
                            <label class="form-label fw-semibold">Konfirmasi Kata Sandi Baru</label>
                            <input type="password" name="password_confirmation" minlength="8" class="form-control" required placeholder="Ulangi kata sandi baru">
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-end p-4">
                        <button type="submit" class="btn btn-primary">Ubah Kata Sandi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Manajemen akun petugas dusun & super admin --}}
    <div class="card card-flush">
        <div class="card-header pt-5">
            <h3 class="card-title fw-bold">Daftar Akun Pengguna</h3>
            <div class="card-toolbar">
                <button type="button" class="btn btn-sm btn-primary" onclick="openUserModal('modal-user-tambah')">
                    <i class="bi bi-plus-lg fs-4 me-1"></i>
                    Tambah Akun
                </button>
            </div>
        </div>

        <div class="card-body pt-0">
            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-6 gy-4 mb-0">
                    <thead>
                        <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                            <th class="min-w-150px">Nama</th>
                            <th class="min-w-180px">Email</th>
                            <th>Hak Akses</th>
                            <th>Dusun</th>
                            <th class="w-120px text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-700 fw-semibold">
                        @foreach ($usersList as $u)
                            @php
                                $payload = [
                                    'id' => $u->id,
                                    'name' => $u->name,
                                    'email' => $u->email,
                                    'role' => $u->role,
                                    'dusun_id' => $u->dusun_id ?? '',
                                ];
                            @endphp
                            <tr>
                                <td class="text-gray-900 fw-bold">{{ $u->name }}</td>
                                <td>{{ $u->email }}</td>
                                <td>
                                    @if ($u->isSuperAdmin())
                                        <span class="badge badge-light-primary fw-semibold">Super Admin</span>
                                    @else
                                        <span class="badge badge-light-info fw-semibold">Petugas Dusun</span>
                                    @endif
                                </td>
                                <td>{{ $u->isSuperAdmin() ? 'Semua Dusun' : ($u->dusun?->nama ?? '-') }}</td>
                                <td class="text-end">
                                    <div class="d-inline-flex align-items-center gap-2">
                                        <button type="button"
                                                class="btn btn-sm btn-icon btn-light btn-active-light-primary"
                                                title="Ubah Password"
                                                onclick='openPasswordUser(@json($payload))'>
                                            <i class="bi bi-key fs-5"></i>
                                        </button>
                                        <button type="button"
                                                class="btn btn-sm btn-icon btn-light btn-active-light-primary"
                                                title="Edit Akun"
                                                onclick='openEditUser(@json($payload))'>
                                            <i class="bi bi-pencil fs-5"></i>
                                        </button>
                                        @if ($u->id !== $user->id)
                                            <button type="button"
                                                    class="btn btn-sm btn-icon btn-light-danger btn-active-danger"
                                                    title="Hapus"
                                                    onclick='openDeleteUser(@json(route("pengaturan.users.destroy", $u->id)), @json($u->name))'>
                                                <i class="bi bi-trash fs-5"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Modal Tambah Akun --}}
    <div id="modal-user-tambah" class="mbg-modal-backdrop" onclick="if (event.target === this) closeUserModal('modal-user-tambah')">
        <div class="card mbg-modal-dialog mbg-modal-sm">
            <div class="card-header">
                <h3 class="card-title fw-bold">Tambah Akun Pengguna</h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeUserModal('modal-user-tambah')">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('pengaturan.users.store') }}">
                @csrf
                <div class="card-body p-6 d-flex flex-column gap-4">
                    <div>
                        <label class="form-label fw-semibold required">Nama</label>
                        <input type="text" name="name" class="form-control" required placeholder="Contoh: Petugas Dusun Karangsari">
                    </div>
                    <div>
                        <label class="form-label fw-semibold required">Email</label>
                        <input type="email" name="email" class="form-control" required placeholder="karangsari@posyandu.id">
                    </div>
                    <div>
                        <label class="form-label fw-semibold required">Kata Sandi</label>
                        <input type="password" name="password" minlength="8" class="form-control" required placeholder="Min. 8 karakter (huruf & angka)">
                    </div>
                    <div>
                        <label class="form-label fw-semibold required">Hak Akses</label>
                        <select name="role" id="tambah-user-role" class="form-select" onchange="toggleDusunSelect('tambah')" required>
                            <option value="petugas_dusun">Petugas Dusun (Tambah, Edit, Pindah &amp; Export Dusun Sendiri)</option>
                            <option value="super_admin">Super Admin (Akses Penuh Semua Dusun)</option>
                        </select>
                    </div>
                    <div id="tambah-user-dusun-wrap">
                        <label class="form-label fw-semibold required">Dusun Tugas</label>
                        <select name="dusun_id" class="form-select">
                            @foreach ($dusunList as $dusun)
                                <option value="{{ $dusun->id }}">{{ $dusun->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2 p-4">
                    <button type="button" class="btn btn-light" onclick="closeUserModal('modal-user-tambah')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Akun --}}
    <div id="modal-user-edit" class="mbg-modal-backdrop" onclick="if (event.target === this) closeUserModal('modal-user-edit')">
        <div class="card mbg-modal-dialog mbg-modal-sm">
            <div class="card-header">
                <h3 class="card-title fw-bold">Edit Akun Pengguna</h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeUserModal('modal-user-edit')">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>
            <form id="form-user-edit" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="card-body p-6 d-flex flex-column gap-4">
                    <div>
                        <label class="form-label fw-semibold required">Nama</label>
                        <input type="text" name="name" id="edit-user-name" class="form-control" required>
                    </div>
                    <div>
                        <label class="form-label fw-semibold required">Email</label>
                        <input type="email" name="email" id="edit-user-email" class="form-control" required>
                    </div>
                    <div>
                        <label class="form-label fw-semibold">Kata Sandi Baru (kosongkan jika tidak diubah)</label>
                        <input type="password" name="password" minlength="8" class="form-control" placeholder="Min. 8 karakter (huruf & angka)">
                    </div>
                    <div>
                        <label class="form-label fw-semibold required">Hak Akses</label>
                        <select name="role" id="edit-user-role" class="form-select" onchange="toggleDusunSelect('edit')" required>
                            <option value="petugas_dusun">Petugas Dusun</option>
                            <option value="super_admin">Super Admin</option>
                        </select>
                    </div>
                    <div id="edit-user-dusun-wrap">
                        <label class="form-label fw-semibold required">Dusun Tugas</label>
                        <select name="dusun_id" id="edit-user-dusun" class="form-select">
                            @foreach ($dusunList as $dusun)
                                <option value="{{ $dusun->id }}">{{ $dusun->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2 p-4">
                    <button type="button" class="btn btn-light" onclick="closeUserModal('modal-user-edit')">Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Reset Password Akun --}}
    <div id="modal-user-password" class="mbg-modal-backdrop" onclick="if (event.target === this) closeUserModal('modal-user-password')">
        <div class="card mbg-modal-dialog mbg-modal-sm">
            <div class="card-header">
                <h3 class="card-title fw-bold">Ubah Password: <span id="password-user-label" class="text-primary"></span></h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeUserModal('modal-user-password')">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>
            <form id="form-user-password" method="POST" action="">
                @csrf
                @method('PUT')
                <div class="card-body p-6 d-flex flex-column gap-4">
                    <div>
                        <label class="form-label fw-semibold required">Kata Sandi Baru</label>
                        <input type="password" name="password" minlength="8" class="form-control" required placeholder="Min. 8 karakter (huruf & angka)">
                    </div>
                    <div>
                        <label class="form-label fw-semibold required">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" name="password_confirmation" minlength="8" class="form-control" required placeholder="Ulangi kata sandi baru">
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2 p-4">
                    <button type="button" class="btn btn-light" onclick="closeUserModal('modal-user-password')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Password</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus Akun --}}
    <div id="modal-user-hapus" class="mbg-modal-backdrop" onclick="if (event.target === this) closeUserModal('modal-user-hapus')">
        <div class="card mbg-modal-dialog mbg-modal-sm">
            <div class="card-header">
                <h3 class="card-title fw-bold text-danger">Hapus Akun</h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" onclick="closeUserModal('modal-user-hapus')">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>
            <form id="form-user-hapus" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="card-body p-6">
                    <p class="mb-0 text-gray-700 fw-semibold">
                        Yakin ingin menghapus akun <strong id="hapus-user-nama" class="text-gray-900"></strong>?
                        Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>
                <div class="card-footer d-flex justify-content-end gap-2 p-4">
                    <button type="button" class="btn btn-light" onclick="closeUserModal('modal-user-hapus')">Batal</button>
                    <button type="submit" class="btn btn-danger">Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openUserModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('is-open');
        if (window.mbgSyncFormWidgets) window.mbgSyncFormWidgets(el);
    }

    function closeUserModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('is-open');
    }

    function toggleDusunSelect(prefix) {
        const role = document.getElementById(prefix + '-user-role');
        const wrap = document.getElementById(prefix + '-user-dusun-wrap');
        if (!role || !wrap) return;

        if (role.value === 'petugas_dusun') {
            wrap.classList.remove('d-none');
        } else {
            wrap.classList.add('d-none');
        }
    }

    function openEditUser(data) {
        document.getElementById('form-user-edit').action = "{{ url('/pengaturan/users') }}/" + data.id;
        document.getElementById('edit-user-name').value = data.name;
        document.getElementById('edit-user-email').value = data.email;
        document.getElementById('edit-user-role').value = data.role;
        document.getElementById('edit-user-dusun').value = data.dusun_id ?? '';
        toggleDusunSelect('edit');
        openUserModal('modal-user-edit');
    }

    function openPasswordUser(data) {
        document.getElementById('form-user-password').action = "{{ url('/pengaturan/users') }}/" + data.id + "/password";
        document.getElementById('password-user-label').textContent = data.name;
        openUserModal('modal-user-password');
    }

    function openDeleteUser(actionUrl, nama) {
        document.getElementById('form-user-hapus').action = actionUrl;
        document.getElementById('hapus-user-nama').textContent = nama;
        openUserModal('modal-user-hapus');
    }
</script>
@endpush
