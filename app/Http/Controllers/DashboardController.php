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

        return view('dashboard', compact(
            'kategoriStats',
            'dusunSummary',
            'totalPenerima',
            'totalLaki',
            'totalPerempuan'
        ));
    }
}
