@extends('layouts.app')

@section('title', 'Pantau Sistem (Developer)')

@section('content')
    <div class="d-flex flex-wrap flex-stack mb-6 gap-3">
        <div class="d-flex flex-column">
            <h1 class="fw-bold fs-2 mb-1">Pantau Sistem Aplikasi</h1>
            <span class="text-muted fw-semibold fs-7">
                Konsol khusus Developer &bull; Tanpa menampilkan data warga Posyandu &bull; {{ $health['server_time_wib'] }}
            </span>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            @if ($hasFullAccess)
                <a href="{{ route('dashboard') }}" class="btn btn-light-primary fw-semibold">
                    <i class="bi bi-grid-1x2 me-1"></i>Ke Dashboard Posyandu
                </a>
                <form method="POST" action="{{ route('dev.toggle-access') }}" data-no-partial class="mb-0">
                    @csrf
                    <input type="hidden" name="enable" value="0">
                    <button type="submit" class="btn btn-warning fw-bold">
                        <i class="bi bi-lock-fill me-1"></i>Tutup Akses Data Posyandu
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('dev.toggle-access') }}" data-no-partial class="mb-0">
                    @csrf
                    <input type="hidden" name="enable" value="1">
                    <button type="submit" class="btn btn-primary fw-bold">
                        <i class="bi bi-unlock-fill me-1"></i>Buka Semua Akses Data Posyandu
                    </button>
                </form>
            @endif
        </div>
    </div>

    @include('partials.alerts')

    {{-- Banner Status Isolasi Data --}}
    <div class="card card-flush mb-6 border {{ $hasFullAccess ? 'border-warning' : 'border-success' }} border-dashed">
        <div class="card-body py-4 px-6 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="symbol symbol-45px">
                    <span class="symbol-label {{ $hasFullAccess ? 'bg-light-warning text-warning' : 'bg-light-success text-success' }}">
                        <i class="bi {{ $hasFullAccess ? 'bi-unlock-fill' : 'bi-shield-lock-fill' }} fs-2"></i>
                    </span>
                </div>
                <div>
                    <div class="fw-bold fs-6 text-gray-900">
                        {{ $hasFullAccess ? 'Mode Akses Penuh Sedang Terbuka' : 'Mode Pantau Sistem Aktif (Data Posyandu Terkunci)' }}
                    </div>
                    <div class="text-muted fs-7 fw-semibold">
                        @if ($hasFullAccess)
                            Seluruh izin data Posyandu (setara Super Admin penuh) sedang aktif di sesi ini. Tutup kembali setelah selesai perbaikan/pengecekan.
                        @else
                            Halaman ini hanya memantau kesehatan server, backup, log error, dan aktivitas teknis — tidak menampilkan data pribadi warga Posyandu.
                        @endif
                    </div>
                </div>
            </div>
            <span class="badge {{ $hasFullAccess ? 'badge-light-warning' : 'badge-light-success' }} fs-7 fw-bold px-3 py-2">
                {{ $hasFullAccess ? 'FULL PERMISSION' : 'MONITOR ONLY' }}
            </span>
        </div>
    </div>

    {{-- 4 Kartu Kesehatan Teknis --}}
    <div class="row g-5 mb-6">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card card-flush h-100">
                <div class="card-body p-6">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted fw-bold text-uppercase fs-8">Database</span>
                        <span class="badge {{ $health['db_ok'] ? 'badge-light-success' : 'badge-light-danger' }} fw-bold">
                            {{ $health['db_ok'] ? 'Terhubung' : 'Error' }}
                        </span>
                    </div>
                    <div class="fs-2 fw-bold text-gray-900 mb-1">
                        {{ $health['db_latency_ms'] !== null ? $health['db_latency_ms'] . ' ms' : 'Offline' }}
                    </div>
                    <div class="text-muted fs-8 fw-semibold">
                        Driver: <code>{{ $health['db_driver'] }}</code>
                        @if ($health['db_error'])
                            <div class="text-danger mt-1">{{ $health['db_error'] }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card card-flush h-100">
                <div class="card-body p-6">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted fw-bold text-uppercase fs-8">Runtime &amp; Mode</span>
                        <span class="badge {{ ($health['app_env'] === 'production' && $health['app_debug']) ? 'badge-light-danger' : 'badge-light-primary' }} fw-bold">
                            {{ strtoupper($health['app_env']) }}
                        </span>
                    </div>
                    <div class="fs-2 fw-bold text-gray-900 mb-1">PHP {{ $health['php_version'] }}</div>
                    <div class="text-muted fs-8 fw-semibold">
                        Laravel {{ $health['laravel_version'] }} &bull; Mem: {{ $health['memory_peak'] }} &bull;
                        Debug: <strong class="{{ $health['app_debug'] ? 'text-danger' : 'text-success' }}">{{ $health['app_debug'] ? 'ON' : 'OFF' }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card card-flush h-100">
                <div class="card-body p-6">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted fw-bold text-uppercase fs-8">Backup &amp; Bot Telegram</span>
                        <span class="badge {{ $health['bot_configured'] ? 'badge-light-success' : 'badge-light-warning' }} fw-bold">
                            {{ $health['bot_configured'] ? 'Aktif' : 'Belum Set' }}
                        </span>
                    </div>
                    <div class="fs-2 fw-bold text-gray-900 mb-1">{{ $health['backup_count'] }} arsip</div>
                    <div class="text-muted fs-8 fw-semibold">
                        Total: {{ $health['backup_size'] }} &bull; ZIP:
                        <strong class="{{ $health['zip_locked'] ? 'text-success' : 'text-warning' }}">
                            {{ $health['zip_locked'] ? 'AES-256' : 'Polos' }}
                        </strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card card-flush h-100">
                <div class="card-body p-6">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted fw-bold text-uppercase fs-8">Log Error Hari Ini</span>
                        <span class="badge {{ $health['log_errors_today'] > 0 ? 'badge-light-danger' : 'badge-light-success' }} fw-bold">
                            {{ $health['log_errors_today'] > 0 ? 'Perlu Cek' : 'Bersih' }}
                        </span>
                    </div>
                    <div class="fs-2 fw-bold text-gray-900 mb-1">{{ $health['log_errors_today'] }} error</div>
                    <div class="text-muted fs-8 fw-semibold">
                        Ukuran folder log: {{ $health['log_size'] }} &bull; Alert 500: {{ $health['notify_errors'] ? 'ON' : 'OFF' }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Baris Status Cron, Ekstensi & Aksi Cepat --}}
    <div class="row g-5 mb-6">
        <div class="col-12 col-lg-7">
            <div class="card card-flush h-100">
                <div class="card-header pt-5">
                    <h3 class="card-title fw-bold fs-5">Jadwal Backup, Cron &amp; Ekstensi PHP</h3>
                </div>
                <div class="card-body pt-2 d-flex flex-column gap-4">
                    <div class="row g-3 fs-7">
                        <div class="col-12 col-sm-6">
                            <div class="p-3 rounded bg-light">
                                <div class="text-muted fs-8 fw-bold text-uppercase">Jadwal Auto-Backup</div>
                                <div class="fw-bold text-gray-900 mt-1">{{ $scheduleSummary }}</div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <div class="p-3 rounded bg-light">
                                <div class="text-muted fs-8 fw-bold text-uppercase">Detak Cron Terakhir</div>
                                <div class="fw-bold text-gray-900 mt-1">{{ $schedule['last_tick_at'] ?? 'Belum terdeteksi' }}</div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="p-3 rounded bg-light">
                                <div class="text-muted fs-8 fw-bold text-uppercase">Backup Terakhir</div>
                                <div class="fw-bold text-gray-900 mt-1">
                                    @if ($schedule['last_backup_at'])
                                        {{ $schedule['last_backup_at'] }}
                                        <span class="text-muted fw-semibold">({{ $schedule['last_backup_trigger'] }}, {{ $schedule['last_backup_size'] }})</span>
                                    @else
                                        Belum pernah dijalankan
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="text-muted fs-8 fw-bold text-uppercase mb-2">Ekstensi PHP Inti</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($health['extensions'] as $ext => $loaded)
                                <span class="badge {{ $loaded ? 'badge-light-success' : 'badge-light-danger' }} fw-semibold fs-8 px-3 py-2">
                                    <i class="bi {{ $loaded ? 'bi-check-circle-fill' : 'bi-x-circle-fill' }} me-1"></i>{{ $ext }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card card-flush h-100">
                <div class="card-header pt-5">
                    <h3 class="card-title fw-bold fs-5">Aksi Perawatan Cepat</h3>
                </div>
                <div class="card-body pt-2 d-flex flex-column gap-3">
                    <form method="POST" action="{{ route('dev.backup-now') }}" class="mb-0">
                        @csrf
                        <button type="submit" class="btn btn-light-primary w-100 text-start fw-semibold d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-cloud-arrow-up me-2"></i>Backup Terkunci &amp; Kirim Telegram</span>
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </form>

                    <form method="POST" action="{{ route('dev.optimize') }}" class="mb-0">
                        @csrf
                        <button type="submit" class="btn btn-light-success w-100 text-start fw-semibold d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-lightning-charge me-2"></i>Segarkan Cache (Optimize)</span>
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </form>

                    <form method="POST" action="{{ route('dev.test-alert') }}" class="mb-0">
                        @csrf
                        <button type="submit" class="btn btn-light-info w-100 text-start fw-semibold d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-telegram me-2"></i>Tes Koneksi &amp; Notif Telegram</span>
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </form>

                    <form method="POST" action="{{ route('dev.clear-logs') }}" class="mb-0">
                        @csrf
                        <button type="submit" class="btn btn-light-danger w-100 text-start fw-semibold d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-trash3 me-2"></i>Bersihkan File Log Laravel</span>
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Kontrol Mode Pemeliharaan (Maintenance Mode 503) --}}
    <div class="card card-flush mb-6 border {{ $maintenance['enabled'] ? 'border-danger' : 'border-gray-200' }} border-dashed">
        <div class="card-header pt-5 pb-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex flex-column">
                <h3 class="fw-bold fs-5 mb-1">
                    <i class="bi bi-tools me-2 {{ $maintenance['enabled'] ? 'text-danger' : 'text-muted' }}"></i>Mode Pemeliharaan Aplikasi (HTTP 503)
                </h3>
                <span class="text-muted fs-8 fw-semibold">
                    Menampilkan halaman pemeliharaan bergaya Portal bagi warga &amp; kader saat update besar. Jalur <code>/dev/*</code>, <code>/login</code>, dan Bot Telegram tetap aktif.
                </span>
            </div>
            <span class="badge {{ $maintenance['enabled'] ? 'badge-light-danger' : 'badge-light-success' }} fs-7 fw-bold px-3 py-2">
                {{ $maintenance['enabled'] ? 'PEMELIHARAAN AKTIF' : 'LAYANAN ONLINE' }}
            </span>
        </div>
        <div class="card-body pt-2">
            @if ($maintenance['enabled'])
                <div class="p-4 rounded bg-light-danger mb-4 fs-7">
                    <div class="fw-bold text-danger mb-1">
                        Sedang aktif sejak {{ $maintenance['enabled_at'] ?? '-' }}
                        @if ($maintenance['enabled_by'])
                            oleh {{ $maintenance['enabled_by'] }}
                        @endif
                        @if ($maintenance['eta'])
                            &bull; Estimasi selesai: {{ $maintenance['eta'] }}
                        @endif
                    </div>
                    <div class="text-gray-800">{{ $maintenance['message'] }}</div>
                </div>
                <form method="POST" action="{{ route('dev.maintenance') }}" data-no-partial class="mb-0">
                    @csrf
                    <input type="hidden" name="enable" value="0">
                    <button type="submit" class="btn btn-success fw-bold">
                        <i class="bi bi-check-circle-fill me-2"></i>Nonaktifkan Mode Pemeliharaan &amp; Buka Layanan
                    </button>
                </form>
            @else
                <form method="POST" action="{{ route('dev.maintenance') }}" data-no-partial class="row g-3 align-items-end mb-0">
                    @csrf
                    <input type="hidden" name="enable" value="1">
                    <div class="col-12 col-lg-6">
                        <label for="mbg-maint-msg" class="form-label fs-8 fw-bold text-muted text-uppercase mb-1">Pesan untuk Warga &amp; Kader (Opsional)</label>
                        <input id="mbg-maint-msg"
                               type="text"
                               name="message"
                               maxlength="320"
                               value="{{ $maintenance['message'] }}"
                               class="form-control form-control-sm"
                               placeholder="Contoh: Aplikasi sedang pembaruan data & peningkatan kecepatan...">
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label for="mbg-maint-eta" class="form-label fs-8 fw-bold text-muted text-uppercase mb-1">Perkiraan Durasi (Opsional)</label>
                        <input id="mbg-maint-eta"
                               type="text"
                               name="eta"
                               maxlength="80"
                               class="form-control form-control-sm"
                               placeholder="Contoh: ±10 menit / 16:30 WIB">
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <button type="submit" class="btn btn-sm btn-danger fw-bold w-100 py-2">
                            <i class="bi bi-tools me-1"></i>Aktifkan Pemeliharaan
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    {{-- Riwayat Aktivitas Sistem (Audit Log — Khusus Developer) --}}
    <div class="card card-flush mb-6">
        <div class="card-header pt-5 pb-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex flex-column">
                <h3 class="fw-bold fs-5 mb-1">Riwayat Aktivitas Aplikasi (100 Terbaru)</h3>
                <span class="text-muted fs-8 fw-semibold">Catatan teknis aksi petugas/admin tanpa menampilkan data pribadi warga.</span>
            </div>
            <form method="GET" action="{{ route('dev.monitor') }}" class="d-flex align-items-center gap-2 mb-0">
                <input type="hidden" name="level" value="{{ $logLevelFilter }}">
                <select name="aksi" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                    <option value="">Semua Aksi</option>
                    <option value="penerima.create" @selected($actionFilter === 'penerima.create')>Tambah Data</option>
                    <option value="penerima.update" @selected($actionFilter === 'penerima.update')>Edit Data</option>
                    <option value="penerima.move" @selected($actionFilter === 'penerima.move')>Pindah Kategori</option>
                    <option value="penerima.import" @selected($actionFilter === 'penerima.import')>Import Excel</option>
                    <option value="penerima.delete" @selected($actionFilter === 'penerima.delete')>Hapus Data</option>
                    <option value="penerima.bulk_delete" @selected($actionFilter === 'penerima.bulk_delete')>Hapus Massal</option>
                    <option value="master_ibu.delete" @selected($actionFilter === 'master_ibu.delete')>Hapus Master Ibu</option>
                    <option value="master_ibu.sync" @selected($actionFilter === 'master_ibu.sync')>Sinkron Master Ibu</option>
                    <option value="user.create" @selected($actionFilter === 'user.create')>Tambah Akun</option>
                    <option value="user.delete" @selected($actionFilter === 'user.delete')>Hapus Akun</option>
                    <option value="dev.access_open" @selected($actionFilter === 'dev.access_open')>Dev Buka Akses</option>
                    <option value="dev.maintenance" @selected($actionFilter === 'dev.maintenance')>Perawatan Sistem</option>
                </select>
            </form>
        </div>
        <div class="card-body pt-2">
            @if ($activityLogs->isEmpty())
                <div class="text-center text-muted py-8 fs-7 fw-semibold">
                    Belum ada catatan aktivitas yang sesuai filter.
                </div>
            @else
                <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                    <table class="table table-row-bordered table-row-gray-200 align-middle gs-0 gy-3 mb-0">
                        <thead>
                            <tr class="fw-bold text-muted fs-8 text-uppercase">
                                <th class="min-w-120px">Waktu (WIB)</th>
                                <th class="min-w-150px">Pelaku</th>
                                <th class="min-w-130px">Aksi</th>
                                <th class="min-w-250px">Ringkasan Teknis</th>
                            </tr>
                        </thead>
                        <tbody class="fw-semibold text-gray-700 fs-7">
                            @foreach ($activityLogs as $log)
                                @php $meta = $log->actionMeta(); @endphp
                                <tr>
                                    <td class="text-muted text-nowrap">
                                        {{ $log->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }}
                                    </td>
                                    <td>
                                        <div class="text-gray-900 fw-bold">{{ $log->user_name }}</div>
                                        <div class="text-muted fs-8">
                                            {{ $log->user_role }}{{ $log->dusun_nama ? ' · ' . $log->dusun_nama : '' }}
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge {{ $meta['badge'] }} fw-semibold">{{ $meta['label'] }}</span>
                                    </td>
                                    <td>{{ $log->summary }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- Viewer Log Error Laravel --}}
    <div class="card card-flush">
        <div class="card-header pt-5 pb-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex flex-column">
                <h3 class="fw-bold fs-5 mb-1">Log Laravel Terbaru</h3>
                <span class="text-muted fs-8 fw-semibold">
                    File: <code>{{ $logViewer['filename'] ?? 'Belum ada file log' }}</code>
                </span>
            </div>
            <div class="btn-group btn-group-sm" role="group">
                @foreach (['ALL' => 'Semua', 'WARNING' => 'Warning+', 'ERROR' => 'Error Saja'] as $lvl => $lbl)
                    <a href="{{ route('dev.monitor', ['level' => $lvl, 'aksi' => $actionFilter]) }}"
                       class="btn {{ $logLevelFilter === $lvl ? 'btn-primary' : 'btn-light' }} fw-semibold">
                        {{ $lbl }}
                    </a>
                @endforeach
            </div>
        </div>
        <div class="card-body pt-2">
            @if (empty($logViewer['entries']))
                <div class="text-center text-muted py-8 fs-7 fw-semibold">
                    Tidak ada catatan log pada filter ini — aplikasi berjalan bersih.
                </div>
            @else
                <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                    <table class="table table-row-bordered table-row-gray-200 align-middle gs-0 gy-2 mb-0">
                        <thead>
                            <tr class="fw-bold text-muted fs-8 text-uppercase">
                                <th class="min-w-140px">Waktu</th>
                                <th class="min-w-90px">Level</th>
                                <th>Pesan</th>
                            </tr>
                        </thead>
                        <tbody class="fs-8">
                            @foreach ($logViewer['entries'] as $entry)
                                @php
                                    $lvlBadge = in_array($entry['level'], ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true)
                                        ? 'badge-light-danger'
                                        : ($entry['level'] === 'WARNING' ? 'badge-light-warning' : 'badge-light-secondary');
                                @endphp
                                <tr>
                                    <td class="text-muted text-nowrap font-monospace">{{ $entry['time'] }}</td>
                                    <td><span class="badge {{ $lvlBadge }} fw-bold">{{ $entry['level'] }}</span></td>
                                    <td class="font-monospace text-gray-800" style="word-break: break-word;">{{ $entry['message'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
