<?php

namespace App\Http\Controllers;

use App\Models\Dusun;
use App\Models\KategoriPenerima;
use App\Models\MasterIbu;
use App\Models\Penerima;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PortalController extends Controller
{
    public const STATS_CACHE_KEY = 'mbg_portal_public_stats_v1';

    public static function clearPublicStatsCache(): void
    {
        Cache::forget(self::STATS_CACHE_KEY);
    }
    public function index()
    {
        return view('portal.index', array_merge(
            $this->publicStats(),
            [
                'result' => session('portal_result'),
            ]
        ));
    }

    public function cakupan()
    {
        return view('portal.cakupan', $this->publicStats());
    }

    public function panduan()
    {
        return view('portal.panduan', $this->publicStats());
    }

    /**
     * Fallback form POST non-AJAX (/verifikasi-nik)
     */
    public function check(Request $request)
    {
        // Honeypot anti-bot: jika kolom tersembunyi terisi, tolak tanpa menyentuh database
        if ($request->filled('website')) {
            abort(422, 'Permintaan tidak valid.');
        }

        $rawNik = preg_replace('/\D/', '', (string) $request->input('nik', ''));
        $request->merge(['nik' => $rawNik]);

        $validated = $request->validate([
            'nik' => ['required', 'digits:16'],
        ], [
            'nik.required' => 'Silakan masukkan 16 digit NIK yang ingin diperiksa.',
            'nik.digits' => 'NIK harus terdiri dari tepat 16 digit angka.',
        ]);

        $payload = $this->buildLookupPayload($validated['nik']);

        return redirect()
            ->route('portal.index', ['#hasil-cek'])
            ->with('portal_result', $payload);
    }

    /**
     * Endpoint JSON publik (POST /api/verifikasi-nik) — tanpa memuat ulang halaman.
     * Hanya mengembalikan data tersamarkan (masked_name, masked_nik) dan status.
     * Field sensitif (tanggal_lahir, alamat, HPHT, LILA, nama_ibu, nik_ibu) TIDAK pernah dikirim.
     */
    public function apiCheck(Request $request): JsonResponse
    {
        if ($request->filled('website')) {
            return response()->json(['message' => 'Permintaan tidak valid.'], 422);
        }

        $rawNik = preg_replace('/\D/', '', (string) $request->input('nik', ''));
        $request->merge(['nik' => $rawNik]);

        $validated = $request->validate([
            'nik' => ['required', 'digits:16'],
        ], [
            'nik.required' => 'Silakan masukkan 16 digit NIK yang ingin diperiksa.',
            'nik.digits' => 'NIK harus terdiri dari tepat 16 digit angka.',
        ]);

        return response()->json($this->buildLookupPayload($validated['nik']));
    }

    private function buildLookupPayload(string $nik): array
    {
        // 1. Cari penerima aktif berdasarkan NIK persis (tanpa wildcard/browsing)
        $penerima = Penerima::with(['kategori', 'dusun'])
            ->where('nik', $nik)
            ->first();

        if ($penerima) {
            $kode = (string) ($penerima->kategori?->kode ?? '');
            $warnings = $penerima->guidelineWarnings($kode);
            $hasCriticalFlag = collect($warnings)->contains(fn ($w) => ($w['type'] ?? '') === 'danger');

            $updatedPeriod = $penerima->updated_at
                ? $penerima->updated_at->locale('id')->translatedFormat('F Y')
                : now()->locale('id')->translatedFormat('F Y');

            if ($hasCriticalFlag) {
                return [
                    'status' => 'VERIFIKASI',
                    'found' => true,
                    'status_label' => 'Proses Verifikasi',
                    'masked_name' => self::maskName($penerima->nama),
                    'masked_nik' => self::maskNik($penerima->nik),
                    'kategori' => $penerima->kategori?->nama ?? '-',
                    'kategori_kode' => $kode,
                    'wilayah_posyandu' => $this->formatWilayah($penerima->dusun?->nama),
                    'updated_at' => $updatedPeriod,
                    'keterangan' => 'Data Anda sudah masuk dalam sistem dan sedang dalam proses verifikasi kelengkapan oleh kader Posyandu Desa Alastengah.',
                ];
            }

            return [
                'status' => 'AKTIF',
                'found' => true,
                'status_label' => 'Terdaftar Aktif',
                'masked_name' => self::maskName($penerima->nama),
                'masked_nik' => self::maskNik($penerima->nik),
                'kategori' => $penerima->kategori?->nama ?? '-',
                'kategori_kode' => $kode,
                'wilayah_posyandu' => $this->formatWilayah($penerima->dusun?->nama),
                'updated_at' => $updatedPeriod,
                'keterangan' => 'Data tercatat aktif dalam daftar penerima manfaat program Makan Bergizi Gratis (MBG) Posyandu Desa Alastengah.',
            ];
        }

        // 2. Cek apakah NIK tercatat sebagai anak pendamping pada Ibu Menyusui (tanpa membocorkan identitas ibu)
        $pendamping = Penerima::with(['kategori', 'dusun'])
            ->where('nik_anak', $nik)
            ->first();

        if ($pendamping) {
            $updatedPeriod = $pendamping->updated_at
                ? $pendamping->updated_at->locale('id')->translatedFormat('F Y')
                : now()->locale('id')->translatedFormat('F Y');

            return [
                'status' => 'AKTIF',
                'found' => true,
                'status_label' => 'Terdaftar Aktif (Anak Pendamping)',
                'masked_name' => self::maskName((string) ($pendamping->nama_anak ?: 'Anak Pendamping')),
                'masked_nik' => self::maskNik($nik),
                'kategori' => 'Ibu Menyusui (Anak Pendamping)',
                'kategori_kode' => 'busui',
                'wilayah_posyandu' => $this->formatWilayah($pendamping->dusun?->nama),
                'updated_at' => $updatedPeriod,
                'keterangan' => 'NIK anak tercatat aktif sebagai pendamping pada kategori Ibu Menyusui dan akan dilanjutkan ke kategori Batita setelah masa menyusui.',
            ];
        }

        // 3. Cek apakah NIK tersimpan di arsip Master Ibu (pernah terdaftar / menunggu pembaruan ke daftar aktif)
        $masterIbu = MasterIbu::with('dusun')
            ->where('nik', $nik)
            ->first();

        if ($masterIbu) {
            $updatedPeriod = $masterIbu->updated_at
                ? $masterIbu->updated_at->locale('id')->translatedFormat('F Y')
                : now()->locale('id')->translatedFormat('F Y');

            return [
                'status' => 'VERIFIKASI',
                'found' => true,
                'status_label' => 'Proses Verifikasi',
                'masked_name' => self::maskName($masterIbu->nama),
                'masked_nik' => self::maskNik($masterIbu->nik),
                'kategori' => 'Arsip Master Ibu Posyandu',
                'kategori_kode' => 'bumil',
                'wilayah_posyandu' => $this->formatWilayah($masterIbu->dusun?->nama),
                'updated_at' => $updatedPeriod,
                'keterangan' => 'Identitas tercatat dalam arsip Posyandu Desa Alastengah dan sedang menunggu verifikasi status kepesertaan aktif oleh kader dusun.',
            ];
        }

        // 4. Tidak ditemukan
        return [
            'status' => 'BELUM_TERDAFTAR',
            'found' => false,
            'status_label' => 'Belum Terdaftar',
            'masked_name' => null,
            'masked_nik' => self::maskNik($nik),
            'kategori' => null,
            'kategori_kode' => null,
            'wilayah_posyandu' => null,
            'updated_at' => null,
            'keterangan' => 'NIK tersebut belum ditemukan dalam daftar penerima aktif MBG Posyandu Desa Alastengah saat ini.',
        ];
    }

    private function formatWilayah(?string $dusunNama): string
    {
        $clean = trim((string) $dusunNama);
        if ($clean === '') {
            return 'Posyandu Desa Alastengah';
        }
        if (stripos($clean, 'posyandu') !== false) {
            return $clean . ' — Desa Alastengah';
        }

        return 'Posyandu Dusun ' . $clean . ' — Desa Alastengah';
    }

    private function publicStats(): array
    {
        return Cache::remember(self::STATS_CACHE_KEY, now()->addSeconds(60), function () {
            $kategoriList = KategoriPenerima::allCached();
            $dusunList = Dusun::orderBy('nama')->get();

            // Single indexed GROUP BY query (aman untuk puluhan ribu data + ratusan pengunjung bersamaan)
            $crossCounts = Penerima::query()
                ->selectRaw('dusun_id, kategori_id, COUNT(*) as total')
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

            $dusunStats = $dusunList->map(function (Dusun $dusun) use ($perDusunKategori, $kodeToId) {
                $map = $perDusunKategori[$dusun->id] ?? [];
                $dusun->bumil_count = $map[$kodeToId['bumil'] ?? -1] ?? 0;
                $dusun->busui_count = $map[$kodeToId['busui'] ?? -1] ?? 0;
                $dusun->batita_count = $map[$kodeToId['batita'] ?? -1] ?? 0;
                $dusun->balita_count = $map[$kodeToId['balita'] ?? -1] ?? 0;
                $dusun->penerima_count = array_sum($map);

                return $dusun;
            });

            $totalPenerima = array_sum($perKategoriTotals);
            $totalDusun = $dusunStats->count();
            $lastUpdatedAt = Penerima::max('updated_at');

            return [
                'kategoriStats' => $kategoriStats,
                'dusunStats' => $dusunStats,
                'totalPenerima' => $totalPenerima,
                'totalDusun' => $totalDusun,
                'lastUpdatedLabel' => $lastUpdatedAt
                    ? Carbon::parse($lastUpdatedAt)->locale('id')->translatedFormat('d F Y')
                    : now()->locale('id')->translatedFormat('d F Y'),
            ];
        });
    }

    /**
     * Sesuai pedoman privasi: hanya huruf pertama tiap kata yang terlihat.
     * Contoh: "Siti Rahayu" -> "S*** R*****"
     */
    public static function maskName(string $name): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $name));
        if ($clean === '') {
            return '****';
        }

        $words = explode(' ', $clean);
        $masked = array_map(function (string $word): string {
            $len = mb_strlen($word);
            if ($len <= 1) {
                return '*';
            }

            return mb_substr($word, 0, 1) . str_repeat('*', max(2, $len - 1));
        }, $words);

        return implode(' ', $masked);
    }

    /**
     * Sesuai pedoman privasi: 4 digit awal + 8 titik tengah + 4 digit akhir.
     * Contoh: "3513125103040004" -> "3513••••••••0004"
     */
    public static function maskNik(string $nik): string
    {
        $digits = preg_replace('/\D/', '', $nik);
        if (strlen($digits) !== 16) {
            return '••••••••••••••••';
        }

        return substr($digits, 0, 4) . '••••••••' . substr($digits, -4);
    }
}
