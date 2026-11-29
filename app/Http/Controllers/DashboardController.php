<?php

namespace App\Http\Controllers;

use App\Models\Dusun;
use App\Models\KategoriPenerima;
use App\Models\Penerima;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $scopedDusunId = $user->isPetugasDusun() ? ($user->dusun_id ?? -1) : null;

        $kategoriList = KategoriPenerima::allCached();
        $dusunList = Dusun::query()
            ->when($scopedDusunId !== null, fn ($q) => $q->where('id', $scopedDusunId))
            ->orderBy('nama')
            ->get();

        // 1 query GROUP BY (dusun_id, kategori_id) menggantikan 10+ subquery correlated whereHas
        $crossCounts = Penerima::query()
            ->selectRaw('dusun_id, kategori_id, COUNT(*) as total')
            ->when($scopedDusunId !== null, fn ($q) => $q->where('dusun_id', $scopedDusunId))
            ->groupBy('dusun_id', 'kategori_id')
            ->get();

        $perKategoriTotals = [];
        $perDusunKategori = [];
        foreach ($crossCounts as $row) {
            $dId = (int) $row->dusun_id;
            $kId = (int) $row->kategori_id;
            $cnt = (int) $row->total;
            $perKategoriTotals[$kId] = ($perKategoriTotals[$kId] ?? 0) + $cnt;
            $perDusunKategori[$dId][$kId] = $cnt;
        }

        $kodeToId = $kategoriList->pluck('id', 'kode');

        $kategoriStats = $kategoriList->map(function (KategoriPenerima $kat) use ($perKategoriTotals) {
            $kat->penerima_count = $perKategoriTotals[$kat->id] ?? 0;

            return $kat;
        });

        $dusunSummary = $dusunList->map(function (Dusun $dusun) use ($perDusunKategori, $kodeToId) {
            $map = $perDusunKategori[$dusun->id] ?? [];
            $dusun->bumil_count = $map[$kodeToId['bumil'] ?? -1] ?? 0;
            $dusun->busui_count = $map[$kodeToId['busui'] ?? -1] ?? 0;
            $dusun->batita_count = $map[$kodeToId['batita'] ?? -1] ?? 0;
            $dusun->balita_count = $map[$kodeToId['balita'] ?? -1] ?? 0;
            $dusun->total_count = array_sum($map);

            return $dusun;
        });

        // 1 query GROUP BY jenis_kelamin menggantikan 3 query COUNT terpisah
        $genderCounts = Penerima::query()
            ->selectRaw('jenis_kelamin, COUNT(*) as total')
            ->when($scopedDusunId !== null, fn ($q) => $q->where('dusun_id', $scopedDusunId))
            ->groupBy('jenis_kelamin')
            ->pluck('total', 'jenis_kelamin');

        $totalLaki = (int) ($genderCounts['L'] ?? 0);
        $totalPerempuan = (int) ($genderCounts['P'] ?? 0);
        $totalPenerima = $totalLaki + $totalPerempuan;

        // 1 query agregat ringan untuk ringkasan "Perlu Tindak Lanjut" (aturan template & pindah kategori)
        $bumilId = (int) ($kodeToId['bumil'] ?? -1);
        $busuiId = (int) ($kodeToId['busui'] ?? -1);
        $batitaId = (int) ($kodeToId['batita'] ?? -1);
        $balitaId = (int) ($kodeToId['balita'] ?? -1);

        $cut6 = now()->subMonths(6)->format('Y-m-d');
        $cut11 = now()->subMonths(11)->format('Y-m-d');
        $cut24 = now()->subMonths(24)->format('Y-m-d');
        $cut36 = now()->subMonths(36)->format('Y-m-d');
        $cut60 = now()->subMonths(60)->format('Y-m-d');

        $alertRow = Penerima::query()
            ->when($scopedDusunId !== null, fn ($q) => $q->where('dusun_id', $scopedDusunId))
            ->selectRaw(
                'SUM(CASE WHEN kategori_id = ? AND hpht IS NOT NULL AND hpht < ? THEN 1 ELSE 0 END) as bumil_hpht_over,'
                . 'SUM(CASE WHEN kategori_id = ? AND tanggal_lahir_anak IS NOT NULL AND tanggal_lahir_anak < ? THEN 1 ELSE 0 END) as busui_anak_over,'
                . 'SUM(CASE WHEN kategori_id = ? AND tanggal_lahir IS NOT NULL AND (tanggal_lahir <= ? OR tanggal_lahir > ?) THEN 1 ELSE 0 END) as batita_perlu_cek,'
                . 'SUM(CASE WHEN kategori_id = ? AND tanggal_lahir IS NOT NULL AND (tanggal_lahir <= ? OR tanggal_lahir > ?) THEN 1 ELSE 0 END) as balita_out_range',
                [
                    $bumilId, $cut11,
                    $busuiId, $cut24,
                    $batitaId, $cut36, $cut6,
                    $balitaId, $cut60, $cut6,
                ]
            )
            ->first();

        $actionAlerts = array_values(array_filter([
            (int) ($alertRow?->bumil_hpht_over ?? 0) > 0 ? [
                'kode' => 'bumil',
                'title' => 'Ibu Hamil — HPHT > 11 bln',
                'desc' => 'Disarankan pindah ke Ibu Menyusui jika sudah melahirkan',
                'count' => (int) $alertRow->bumil_hpht_over,
                'severity' => 'danger',
                'url' => route('penerima.index', ['kategori' => 'bumil', 'status_validasi' => 'merah']),
            ] : null,
            (int) ($alertRow?->busui_anak_over ?? 0) > 0 ? [
                'kode' => 'busui',
                'title' => 'Ibu Menyusui — Anak > 2 thn',
                'desc' => 'Melewati batas 2 thn template Excel, pindah ke Batita / Balita',
                'count' => (int) $alertRow->busui_anak_over,
                'severity' => 'danger',
                'url' => route('penerima.index', ['kategori' => 'busui', 'status_validasi' => 'merah']),
            ] : null,
            (int) ($alertRow?->batita_perlu_cek ?? 0) > 0 ? [
                'kode' => 'batita',
                'title' => 'Batita — Usia ≥ 3 thn / < 6 bln',
                'desc' => 'Siap dipindahkan ke kategori Balita atau cek batas usia',
                'count' => (int) $alertRow->batita_perlu_cek,
                'severity' => 'warning',
                'url' => route('penerima.index', ['kategori' => 'batita', 'status_validasi' => 'bermasalah']),
            ] : null,
            (int) ($alertRow?->balita_out_range ?? 0) > 0 ? [
                'kode' => 'balita',
                'title' => 'Balita — Usia ≥ 5 thn / < 6 bln',
                'desc' => 'Di luar rentang 6–59 bulan aturan template Excel',
                'count' => (int) $alertRow->balita_out_range,
                'severity' => 'danger',
                'url' => route('penerima.index', ['kategori' => 'balita', 'status_validasi' => 'merah']),
            ] : null,
        ]));

        return view('dashboard', compact(
            'kategoriStats',
            'dusunSummary',
            'totalPenerima',
            'totalLaki',
            'totalPerempuan',
            'actionAlerts'
        ));
    }
}
