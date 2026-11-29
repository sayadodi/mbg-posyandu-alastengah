<?php

namespace App\Http\Controllers;

use App\Models\Dusun;
use App\Models\MasterIbu;
use App\Models\Penerima;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MasterIbuController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $scopedDusunId = $user->isPetugasDusun() ? ($user->dusun_id ?? -1) : null;

        $dusunList = Dusun::query()
            ->when($scopedDusunId, fn ($q) => $q->where('id', $scopedDusunId))
            ->orderBy('nama')
            ->get();

        $query = MasterIbu::with('dusun');

        if ($scopedDusunId !== null) {
            $query->where('dusun_id', $scopedDusunId);
        } elseif ($dusunId = $request->query('dusun_id')) {
            $query->where('dusun_id', $dusunId);
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $escaped = addcslashes($search, '%_\\');
            $query->where(function ($q) use ($escaped) {
                $q->where('nama', 'like', "%{$escaped}%")
                    ->orWhere('nik', 'like', "%{$escaped}%");
            });
        }

        $perPage = in_array((int) $request->query('per_page', 15), [15, 30, 50, 100], true)
            ? (int) $request->query('per_page', 15)
            : 15;

        $masterIbuList = $query->orderBy('nama')->paginate($perPage)->withQueryString();

        $niks = $masterIbuList->getCollection()->pluck('nik')->all();

        $activeAsRecipient = empty($niks)
            ? collect()
            : Penerima::with('kategori')
                ->select(['id', 'kategori_id', 'nik', 'nama_anak'])
                ->whereIn('nik', $niks)
                ->get()
                ->keyBy('nik');

        $childrenByMother = empty($niks)
            ? collect()
            : Penerima::with('kategori')
                ->select(['id', 'kategori_id', 'nik', 'nama', 'nik_ibu'])
                ->whereIn('nik_ibu', $niks)
                ->orderBy('nama')
                ->get()
                ->groupBy('nik_ibu');

        return view('master-ibu.index', [
            'masterIbuList' => $masterIbuList,
            'dusunList' => $dusunList,
            'activeAsRecipient' => $activeAsRecipient,
            'childrenByMother' => $childrenByMother,
            'perPage' => $perPage,
        ]);
    }

    /**
     * Endpoint pencarian ringan untuk Select2 AJAX (skalabel hingga puluhan ribu data Master Ibu).
     */
    public function search(Request $request): JsonResponse
    {
        $user = $request->user();
        $scopedDusunId = $user->isPetugasDusun() ? ($user->dusun_id ?? -1) : null;
        $q = trim((string) $request->query('q', ''));

        $items = MasterIbu::query()
            ->select(['id', 'dusun_id', 'nik', 'nama', 'tanggal_lahir'])
            ->when($scopedDusunId !== null, fn ($query) => $query->where('dusun_id', $scopedDusunId))
            ->when($q !== '', function ($query) use ($q) {
                $escaped = addcslashes($q, '%_\\');
                $query->where(function ($sub) use ($escaped) {
                    $sub->where('nama', 'like', "%{$escaped}%")
                        ->orWhere('nik', 'like', "%{$escaped}%");
                });
            })
            ->orderBy('nama')
            ->limit(25)
            ->get()
            ->map(function (MasterIbu $ibu) {
                $tglYmd = $ibu->tanggal_lahir?->format('Y-m-d') ?? '';
                $tglLabel = $ibu->tanggal_lahir ? ' (' . $ibu->tanggal_lahir->format('d/m/Y') . ')' : '';

                return [
                    'id' => $ibu->id,
                    'text' => "{$ibu->nama} — {$ibu->nik}{$tglLabel}",
                    'nama' => $ibu->nama,
                    'nik' => $ibu->nik,
                    'tanggal_lahir' => $tglYmd,
                    'dusun_id' => $ibu->dusun_id,
                ];
            });

        return response()->json(['results' => $items]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if ($user->isPetugasDusun()) {
            abort_unless((bool) $user->dusun_id, 403, 'Akun petugas belum terhubung ke dusun manapun.');
            $request->merge(['dusun_id' => $user->dusun_id]);
        }

        $validated = $this->validateMasterIbu($request);

        MasterIbu::create([
            'dusun_id' => $validated['dusun_id'],
            'nik' => $validated['nik'],
            'nama' => mb_strtoupper(trim($validated['nama'])),
            'tanggal_lahir' => $validated['tanggal_lahir'] ?: null,
        ]);

        $redirect = redirect()
            ->route('master-ibu.index')
            ->with('success', 'Data Master Ibu berhasil ditambahkan.');

        if ($warning = $this->nikMismatchWarning($validated)) {
            $redirect->with('warning', 'Peringatan NIK: ' . $warning);
        }

        return $redirect;
    }

    public function update(Request $request, MasterIbu $masterIbu)
    {
        $user = $request->user();
        if ($user->isPetugasDusun()) {
            abort_unless($user->dusun_id && (int) $masterIbu->dusun_id === (int) $user->dusun_id, 403);
            $request->merge(['dusun_id' => $user->dusun_id]);
        }

        $validated = $this->validateMasterIbu($request, $masterIbu->id);
        $oldNik = $masterIbu->nik;

        DB::transaction(function () use ($masterIbu, $validated, $oldNik, $user) {
            $newNama = mb_strtoupper(trim($validated['nama']));
            $newTgl = $validated['tanggal_lahir'] ?: null;

            $masterIbu->update([
                'dusun_id' => $validated['dusun_id'],
                'nik' => $validated['nik'],
                'nama' => $newNama,
                'tanggal_lahir' => $newTgl,
            ]);

            // Ikut lengkapi data ibu pada anak Batita/Balita yang NIK ibunya cocok (tetap ter-scope dusun untuk Petugas)
            Penerima::query()
                ->where('nik_ibu', $oldNik)
                ->when($user->isPetugasDusun(), fn ($q) => $q->where('dusun_id', $user->dusun_id))
                ->update([
                    'nama_ibu' => $newNama,
                    'nik_ibu' => $validated['nik'],
                    'tanggal_lahir_ibu' => $newTgl,
                ]);
        });

        $redirect = redirect()
            ->route('master-ibu.index')
            ->with('success', 'Data Master Ibu berhasil diperbarui.');

        if ($warning = $this->nikMismatchWarning($validated)) {
            $redirect->with('warning', 'Peringatan NIK: ' . $warning);
        }

        return $redirect;
    }

    public function destroy(Request $request, MasterIbu $masterIbu)
    {
        $user = $request->user();
        if ($user->isPetugasDusun()) {
            abort_unless((bool) $user->dusun_id && (int) $masterIbu->dusun_id === (int) $user->dusun_id, 403);
        }

        $activeRecipient = Penerima::with('kategori')
            ->where('nik', $masterIbu->nik)
            ->first();
        $connectedChildrenCount = Penerima::where('nik_ibu', $masterIbu->nik)->count();

        $isConnected = $activeRecipient !== null || $connectedChildrenCount > 0;

        // Proteksi hapus jika masih terhubung ke data aktif, KECUALI jika NIK bermasalah / salah NIK
        if ($isConnected && ! $masterIbu->hasInvalidNik()) {
            $reasons = [];
            if ($activeRecipient) {
                $reasons[] = 'tercatat aktif di ' . ($activeRecipient->kategori?->nama ?? 'Penerima');
            }
            if ($connectedChildrenCount > 0) {
                $reasons[] = "terhubung dengan {$connectedChildrenCount} data anak di Batita/Balita";
            }

            return redirect()
                ->route('master-ibu.index')
                ->with(
                    'error',
                    "Master Ibu {$masterIbu->nama} tidak dapat dihapus karena masih " . implode(' dan ', $reasons) . '. Hapus atau ubah data penerima terkait terlebih dahulu.'
                );
        }

        $masterIbu->delete();

        return redirect()
            ->route('master-ibu.index')
            ->with('success', 'Data Master Ibu berhasil dihapus.');
    }

    public function sync(Request $request)
    {
        $user = $request->user();
        $scopedDusunId = $user->isPetugasDusun() ? ($user->dusun_id ?? -1) : null;

        $kategoriCodes = \App\Models\KategoriPenerima::pluck('kode', 'id');
        $synced = 0;

        Penerima::query()
            ->select(['id', 'dusun_id', 'kategori_id', 'nik', 'nama', 'tanggal_lahir', 'nama_ibu', 'nik_ibu', 'tanggal_lahir_ibu'])
            ->when($scopedDusunId !== null, fn ($q) => $q->where('dusun_id', $scopedDusunId))
            ->chunkById(500, function ($chunk) use ($kategoriCodes, $scopedDusunId, &$synced) {
                $batch = [];
                foreach ($chunk as $penerima) {
                    $kode = $kategoriCodes[$penerima->kategori_id] ?? null;

                    if (in_array($kode, ['bumil', 'busui'], true)) {
                        $batch[] = [
                            'dusun_id' => (int) $penerima->dusun_id,
                            'nik' => $penerima->nik,
                            'nama' => $penerima->nama,
                            'tanggal_lahir' => $penerima->tanggal_lahir?->format('Y-m-d'),
                        ];
                    } elseif (in_array($kode, ['batita', 'balita'], true) && $penerima->nik_ibu && $penerima->nama_ibu) {
                        $batch[] = [
                            'dusun_id' => (int) $penerima->dusun_id,
                            'nik' => $penerima->nik_ibu,
                            'nama' => $penerima->nama_ibu,
                            'tanggal_lahir' => $penerima->tanggal_lahir_ibu?->format('Y-m-d'),
                        ];
                    }
                }

                if (! empty($batch)) {
                    $synced += MasterIbu::bulkSync($batch, $scopedDusunId);
                }
            });

        return redirect()
            ->route('master-ibu.index')
            ->with('success', "Sinkronisasi selesai ({$synced} data ibu tersimpan/diperbarui dari Bumil, Busui, Batita & Balita).");
    }

    private function validateMasterIbu(Request $request, ?int $ignoreId = null): array
    {
        $validator = Validator::make($request->all(), [
            'dusun_id' => ['required', 'exists:dusun,id'],
            'nik' => [
                'required',
                'digits:16',
                Rule::unique('master_ibu', 'nik')->ignore($ignoreId),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'tanggal_lahir' => ['nullable', 'date', 'before_or_equal:today'],
        ], [
            'dusun_id.required' => 'Dusun wajib dipilih.',
            'nik.required' => 'NIK ibu wajib diisi.',
            'nik.digits' => 'NIK ibu harus tepat 16 digit angka.',
            'nik.unique' => 'NIK ibu sudah terdaftar di Master Ibu.',
            'nama.required' => 'Nama ibu wajib diisi.',
            'tanggal_lahir.date' => 'Tanggal lahir ibu tidak valid.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir ibu tidak boleh di masa depan.',
        ]);

        return $validator->validate();
    }

    private function nikMismatchWarning(array $validated): ?string
    {
        $nik = (string) ($validated['nik'] ?? '');
        $dobRaw = $validated['tanggal_lahir'] ?? null;

        if (! preg_match('/^\d{16}$/', $nik) || ! $dobRaw) {
            return null;
        }

        try {
            $dob = Carbon::parse($dobRaw);
            $expected = Penerima::expectedDobSegmentFrom($dob, 'P');
            $actual = substr($nik, 6, 6);
            if ($actual !== $expected) {
                return "Digit ke-7 s/d 12 NIK ibu ({$actual}) tidak sesuai Tanggal Lahir Ibu (seharusnya {$expected}).";
            }
        } catch (\Throwable) {
        }

        return null;
    }
}
