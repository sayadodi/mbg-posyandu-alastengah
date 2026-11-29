@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $user = auth()->user();
        $isSuperAdmin = $user?->isSuperAdmin() ?? false;
        $petugasDusunNama = trim((string) ($user?->dusun?->nama ?? ''));
        $petugasDusunLabel = $petugasDusunNama === ''
            ? '-'
            : (\Illuminate\Support\Str::startsWith(mb_strtolower($petugasDusunNama), ['dusun ', 'posyandu '])
                ? $petugasDusunNama
                : 'Dusun ' . $petugasDusunNama);
        $iconMap = [
            'bumil' => 'bi-person-circle',
            'busui' => 'bi-person-badge',
            'batita' => 'bi-person',
            'balita' => 'bi-people',
        ];
    @endphp

    <div class="d-flex flex-wrap flex-stack mb-6 gap-3">
        <div class="d-flex flex-column">
            <h1 class="fw-bold fs-2 mb-1">Dashboard</h1>
            <span class="text-muted fw-semibold fs-7">
                @if ($isSuperAdmin)
                    Ringkasan keseluruhan penerima MBG —
                    <strong class="text-gray-800">{{ $totalPenerima }}</strong> penerima
                    ({{ $totalLaki }} L / {{ $totalPerempuan }} P)
                @else
                    Ringkasan penerima MBG <strong class="text-gray-800">{{ $petugasDusunLabel }}</strong> —
                    <strong class="text-gray-800">{{ $totalPenerima }}</strong> penerima
                    ({{ $totalLaki }} L / {{ $totalPerempuan }} P)
                @endif
            </span>
        </div>
        <span class="badge badge-light-primary fs-7 fw-semibold px-3 py-2">
            {{ $isSuperAdmin ? 'Super Admin • Semua Dusun' : 'Petugas • ' . $petugasDusunLabel }}
        </span>
    </div>

    {{-- 1. Jumlah overall per kategori --}}
    <div class="row g-5 mb-7">
        @foreach ($kategoriStats as $stat)
            <div class="col-12 col-sm-6 col-xl-3">
                <a href="{{ route('penerima.index', ['kategori' => $stat->kode]) }}" class="text-decoration-none d-block h-100">
                    <div class="card card-flush h-100 mbg-stat-card">
                        <div class="card-body d-flex align-items-center justify-content-between py-5">
                            <div class="d-flex flex-column min-w-0">
                                <span class="text-muted fw-bold text-uppercase fs-8 mb-1">{{ $stat->nama }}</span>
                                <span class="fs-2hx fw-bold text-gray-900 lh-1">{{ $stat->penerima_count }}</span>
                                <span class="text-muted fw-semibold fs-7 mt-1">Penerima aktif</span>
                            </div>
                            <span class="mbg-stat-icon mbg-icon-{{ $stat->kode }}">
                                <i class="bi {{ $iconMap[$stat->kode] ?? 'bi-people' }} fs-2"></i>
                            </span>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    @if (! empty($actionAlerts))
        <div class="card card-flush mb-7 border border-dashed border-warning">
            <div class="card-header pt-5 pb-3">
                <div class="card-title d-flex flex-column">
                    <h3 class="fw-bold fs-4 mb-1 d-flex align-items-center gap-2">
                        <i class="bi bi-bell-fill text-warning fs-4"></i>
                        <span>Perlu Tindak Lanjut &amp; Pindah Kategori</span>
                    </h3>
                    <span class="text-muted fw-semibold fs-7">
                        Data yang sudah melewati batas usia kategori atau aturan template Excel — klik untuk langsung melihat &amp; memindahkan
                    </span>
                </div>
                <div class="card-toolbar">
                    <span class="badge badge-light-warning fw-bold fs-7">
                        {{ collect($actionAlerts)->sum('count') }} data perlu dicek
                    </span>
                </div>
            </div>
            <div class="card-body pt-0 pb-5">
                <div class="row g-4">
                    @foreach ($actionAlerts as $alert)
                        <div class="col-12 col-md-6">
                            <a href="{{ $alert['url'] }}" class="d-flex align-items-center justify-content-between gap-3 p-4 rounded border border-{{ $alert['severity'] }} bg-light-{{ $alert['severity'] }} text-decoration-none h-100">
                                <div class="min-w-0">
                                    <div class="fw-bold text-gray-900 fs-6 mb-1">{{ $alert['title'] }}</div>
                                    <div class="text-gray-700 fw-semibold fs-8">{{ $alert['desc'] }}</div>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                    <span class="badge badge-{{ $alert['severity'] }} fs-6 fw-bold px-3 py-2">{{ $alert['count'] }}</span>
                                    <i class="bi bi-arrow-right-circle fs-4 text-{{ $alert['severity'] }}"></i>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- 2. Ringkasan semua dusun --}}
    <div class="card card-flush">
        <div class="card-header pt-5">
            <div class="card-title d-flex flex-column">
                <h3 class="fw-bold fs-4 mb-1">
                    {{ $isSuperAdmin ? 'Ringkasan Semua Dusun' : 'Ringkasan ' . $petugasDusunLabel }}
                </h3>
                <span class="text-muted fw-semibold fs-7">Distribusi penerima MBG berdasarkan kategori di setiap dusun</span>
            </div>
            <div class="card-toolbar">
                <span class="badge badge-light-primary fw-semibold">{{ $dusunSummary->count() }} dusun</span>
            </div>
        </div>

        <div class="card-body pt-0">
            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-6 gy-4 mb-0">
                    <thead>
                        <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                            <th class="w-50px">No</th>
                            <th class="min-w-150px">Nama Dusun</th>
                            <th class="text-center">Ibu Hamil</th>
                            <th class="text-center">Ibu Menyusui</th>
                            <th class="text-center">Batita</th>
                            <th class="text-center">Balita</th>
                            <th class="text-center">Total</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-700 fw-semibold">
                        @forelse ($dusunSummary as $idx => $dusun)
                            <tr>
                                <td class="text-muted">{{ $idx + 1 }}</td>
                                <td class="text-gray-900 fw-bold">{{ $dusun->nama }}</td>
                                <td class="text-center">
                                    <a href="{{ route('penerima.index', ['kategori' => 'bumil', 'dusun_id' => $dusun->id]) }}" class="text-gray-700 text-hover-primary fw-semibold">{{ $dusun->bumil_count }}</a>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('penerima.index', ['kategori' => 'busui', 'dusun_id' => $dusun->id]) }}" class="text-gray-700 text-hover-primary fw-semibold">{{ $dusun->busui_count }}</a>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('penerima.index', ['kategori' => 'batita', 'dusun_id' => $dusun->id]) }}" class="text-gray-700 text-hover-primary fw-semibold">{{ $dusun->batita_count }}</a>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('penerima.index', ['kategori' => 'balita', 'dusun_id' => $dusun->id]) }}" class="text-gray-700 text-hover-primary fw-semibold">{{ $dusun->balita_count }}</a>
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-light-primary fw-bold">{{ $dusun->total_count }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-12">
                                    <div class="d-flex flex-column align-items-center gap-3">
                                        <i class="bi bi-house-door fs-2x text-muted"></i>
                                        <div class="text-muted fw-semibold">Belum ada data dusun yang terdaftar.</div>
                                        @if ($isSuperAdmin)
                                            <a href="{{ route('dusun.index') }}" class="btn btn-sm btn-primary">
                                                <i class="bi bi-plus-lg me-1"></i>Kelola Dusun
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($dusunSummary->isNotEmpty())
                        <tfoot class="fw-bold text-gray-900 bg-light">
                            <tr>
                                <td colspan="2">Total Keseluruhan</td>
                                <td class="text-center">{{ $dusunSummary->sum('bumil_count') }}</td>
                                <td class="text-center">{{ $dusunSummary->sum('busui_count') }}</td>
                                <td class="text-center">{{ $dusunSummary->sum('batita_count') }}</td>
                                <td class="text-center">{{ $dusunSummary->sum('balita_count') }}</td>
                                <td class="text-center">
                                    <span class="badge badge-primary fw-bold">{{ $dusunSummary->sum('total_count') }}</span>
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
@endsection
