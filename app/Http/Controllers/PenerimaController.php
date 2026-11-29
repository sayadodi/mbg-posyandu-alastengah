<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Dusun;
use App\Models\KategoriPenerima;
use App\Models\MasterIbu;
use App\Models\NilaiKolomDinamis;
use App\Models\Penerima;
use App\Services\PenerimaImportService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PenerimaController extends Controller
{
    public function __construct(private readonly PenerimaImportService $importService)
    {
    }
    public function index(Request $request, string $kategori)
    {
        $user = $request->user();
        $scopedDusunId = $user->isPetugasDusun() ? ($user->dusun_id ?? -1) : null;

        $kategoriModel = KategoriPenerima::findByKodeOrFail($kategori);
        $kolomList = $kategoriModel->kolomAktif();
        $dusunList = Dusun::query()
            ->when($scopedDusunId, fn ($q) => $q->where('id', $scopedDusunId))
            ->orderBy('nama')
            ->get();

        $baseQuery = Penerima::query()
            ->where('kategori_id', $kategoriModel->id);

        if ($scopedDusunId !== null) {
            $baseQuery->where('dusun_id', $scopedDusunId);
        } elseif ($dusunId = $request->query('dusun_id')) {
            $baseQuery->where('dusun_id', $dusunId);
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $escaped = addcslashes($search, '%_\\');
            $baseQuery->where(function ($q) use ($escaped) {
                $q->where('nama', 'like', "%{$escaped}%")
                    ->orWhere('nik', 'like', "%{$escaped}%")
                    ->orWhere('nama_ibu', 'like', "%{$escaped}%")
                    ->orWhere('nik_ibu', 'like', "%{$escaped}%")
                    ->orWhere('nama_anak', 'like', "%{$escaped}%")
                    ->orWhere('nik_anak', 'like', "%{$escaped}%");
            });
        }

        if ($jk = $request->query('jenis_kelamin')) {
            if (in_array($jk, ['L', 'P'], true)) {
                $baseQuery->where('jenis_kelamin', $jk);
            }
        }

        $perPage = in_array((int) $request->query('per_page', 15), [15, 30, 50, 100], true)
            ? (int) $request->query('per_page', 15)
            : 15;

        $statusValidasi = $request->query('status_validasi');
        if (in_array($statusValidasi, ['bermasalah', 'merah', 'kuning', 'valid'], true)) {
            $matchingIds = $this->matchingValidationIds($baseQuery, $kategoriModel->kode, $statusValidasi);
            $totalMatching = count($matchingIds);
            $page = max(1, (int) $request->query('page', 1));
            $pageIds = array_slice($matchingIds, ($page - 1) * $perPage, $perPage);

            $pageItems = empty($pageIds)
                ? collect()
                : Penerima::with(['dusun', 'nilaiKolom'])
                    ->whereIn('id', $pageIds)
                    ->orderByDesc('id')
                    ->get();

            $penerimaList = new LengthAwarePaginator(
                $pageItems,
                $totalMatching,
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $penerimaList = (clone $baseQuery)
                ->with(['dusun', 'nilaiKolom'])
                ->orderByDesc('id')
                ->paginate($perPage)
                ->withQueryString();
        }

        // Batasi initial preload Master Ibu ke 25 baris; pencarian lengkap memakai Select2 AJAX (/master-ibu/search)
        $masterIbuList = MasterIbu::query()
            ->select(['id', 'dusun_id', 'nik', 'nama', 'tanggal_lahir'])
            ->when($scopedDusunId !== null, fn ($q) => $q->where('dusun_id', $scopedDusunId))
            ->orderBy('nama')
            ->limit(25)
            ->get();

        $masterIbuActiveMap = $masterIbuList->isEmpty()
            ? collect()
            : Penerima::with(['kategori:id,kode,nama', 'dusun:id,nama'])
                ->whereIn('nik', $masterIbuList->pluck('nik'))
                ->get(['id', 'dusun_id', 'kategori_id', 'nik'])
                ->keyBy('nik');

        return view('penerima.index', [
            'kategori' => $kategoriModel,
            'kolomList' => $kolomList,
            'dusunList' => $dusunList,
            'penerimaList' => $penerimaList,
            'masterIbuList' => $masterIbuList,
            'masterIbuActiveMap' => $masterIbuActiveMap,
            'perPage' => $perPage,
        ]);
    }

    public function store(Request $request, string $kategori)
    {
        $user = $request->user();
        if ($user->isPetugasDusun()) {
            abort_unless((bool) $user->dusun_id, 403, 'Akun petugas belum terhubung ke dusun manapun.');
            $request->merge(['dusun_id' => $user->dusun_id]);
        }

        $kategoriModel = KategoriPenerima::findByKodeOrFail($kategori);
        $kolomList = $kategoriModel->kolomAktif();

        $validated = $this->validatePenerima($request, $kategoriModel, $kolomList);

        try {
            DB::transaction(function () use ($validated, $kategoriModel, $kolomList) {
                $penerima = Penerima::create(array_merge([
                    'dusun_id' => $validated['dusun_id'],
                    'kategori_id' => $kategoriModel->id,
                    'nik' => $validated['nik'],
                    'nama' => $validated['nama'],
                    'tanggal_lahir' => $validated['tanggal_lahir'],
                    'jenis_kelamin' => $validated['jenis_kelamin'],
                ], $this->extractCategoryCompanionFields($kategoriModel->kode, $validated)));

                $this->syncDynamicValues($penerima, $kolomList, $validated['kolom'] ?? []);
                $this->syncHphtBetweenFieldAndDynamic($penerima, $kategoriModel, $kolomList, $validated);
                $this->syncMasterIbuFromPenerima($penerima, $kategoriModel->kode);
            });
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                return back()
                    ->withInput()
                    ->withErrors(['nik' => 'NIK / NISN tersebut baru saja didaftarkan oleh petugas lain.']);
            }
            throw $e;
        }

        ActivityLog::record(
            'penerima.create',
            "Menambahkan 1 data {$kategoriModel->nama}",
            (int) $validated['dusun_id']
        );

        $redirect = redirect()
            ->route('penerima.index', ['kategori' => $kategori])
            ->with('success', "Data {$kategoriModel->nama} berhasil ditambahkan.");

        $saveWarnings = array_merge(
            $this->collectCategoryAgeWarnings($kategoriModel, $validated),
            $this->collectNikMismatchWarnings($validated)
        );
        if (! empty($saveWarnings)) {
            $redirect->with('warning', 'Peringatan Data: ' . implode(' ', $saveWarnings));
        }

        return $redirect;
    }

    public function update(Request $request, string $kategori, Penerima $penerima)
    {
        $user = $request->user();
        if ($user->isPetugasDusun()) {
            abort_unless((bool) $user->dusun_id && (int) $penerima->dusun_id === (int) $user->dusun_id, 403);
            $request->merge(['dusun_id' => $user->dusun_id]);
        }

        $kategoriModel = KategoriPenerima::findByKodeOrFail($kategori);
        abort_unless($penerima->kategori_id === $kategoriModel->id, 404);

        if ($request->filled('expected_updated_at')) {
            $currentVersion = $penerima->updated_at?->toIso8601String();
            if ($currentVersion && $request->input('expected_updated_at') !== $currentVersion) {
                return redirect()
                    ->route('penerima.index', ['kategori' => $kategori])
                    ->with('warning', "Data {$penerima->nama} baru saja diubah oleh petugas lain. Silakan periksa data terbaru sebelum menyimpan ulang.");
            }
        }

        $kolomList = $kategoriModel->kolomAktif();
        $validated = $this->validatePenerima($request, $kategoriModel, $kolomList, $penerima->id);

        try {
            DB::transaction(function () use ($penerima, $kategoriModel, $validated, $kolomList) {
                $penerima->update(array_merge([
                    'dusun_id' => $validated['dusun_id'],
                    'nik' => $validated['nik'],
                    'nama' => $validated['nama'],
                    'tanggal_lahir' => $validated['tanggal_lahir'],
                    'jenis_kelamin' => $validated['jenis_kelamin'],
                ], $this->extractCategoryCompanionFields($kategoriModel->kode, $validated)));

                $this->syncDynamicValues($penerima, $kolomList, $validated['kolom'] ?? []);
                $this->syncHphtBetweenFieldAndDynamic($penerima, $kategoriModel, $kolomList, $validated);
                $this->syncMasterIbuFromPenerima($penerima, $kategoriModel->kode);
            });
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                return back()
                    ->withInput()
                    ->withErrors(['nik' => 'NIK / NISN tersebut sudah digunakan oleh data lain.']);
            }
            throw $e;
        }

        ActivityLog::record(
            'penerima.update',
            "Memperbarui 1 data {$kategoriModel->nama}",
            (int) $penerima->dusun_id
        );

        $redirect = redirect()
            ->route('penerima.index', ['kategori' => $kategori])
            ->with('success', "Data {$penerima->nama} berhasil diperbarui.");

        $saveWarnings = array_merge(
            $this->collectCategoryAgeWarnings($kategoriModel, $validated),
            $this->collectNikMismatchWarnings($validated)
        );
        if (! empty($saveWarnings)) {
            $redirect->with('warning', 'Peringatan Data: ' . implode(' ', $saveWarnings));
        }

        return $redirect;
    }

    private function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return $sqlState === '23000' || $driverCode === 1062 || $driverCode === 19;
    }

    public function moveCategory(Request $request, string $kategori, Penerima $penerima)
    {
        $user = $request->user();
        if ($user->isPetugasDusun()) {
            abort_unless((bool) $user->dusun_id && (int) $penerima->dusun_id === (int) $user->dusun_id, 403);
        }

        $allowedTransitions = [
            'bumil' => ['busui'],
            'busui' => ['batita', 'balita'],
            'batita' => ['balita'],
        ];

        $sourceKategori = KategoriPenerima::where('kode', $kategori)->firstOrFail();
        abort_unless($penerima->kategori_id === $sourceKategori->id, 404);
        abort_unless(isset($allowedTransitions[$sourceKategori->kode]), 422, 'Kategori ini tidak dapat dipindahkan.');

        $allowedTargets = $allowedTransitions[$sourceKategori->kode];
        $targetKode = $allowedTargets[0];
        if ($request->filled('target_kode')) {
            $requestedTarget = (string) $request->input('target_kode');
            if (! in_array($requestedTarget, $allowedTargets, true)) {
                abort(422, 'Perpindahan kategori tujuan tidak diizinkan.');
            }
            $targetKode = $requestedTarget;
        }

        $targetKategori = KategoriPenerima::where('kode', $targetKode)->firstOrFail();

        $companionData = [];
        $moveWarnings = [];

        if ($targetKode === 'busui') {
            $moveValidator = Validator::make($request->all(), [
                'nama_anak' => ['nullable', 'string', 'max:255'],
                'nik_anak' => ['nullable', 'digits:16'],
                'tanggal_lahir_anak' => ['nullable', 'date', 'before_or_equal:today'],
                'lila_anak' => ['nullable', 'numeric', 'min:0'],
            ], [
                'nik_anak.digits' => 'NIK anak pendamping harus tepat 16 digit angka.',
                'tanggal_lahir_anak.before_or_equal' => 'Tanggal lahir anak tidak boleh di masa depan.',
                'lila_anak.numeric' => 'LILA anak harus berupa angka.',
            ]);
            $moveValidator->after(function ($validator) use ($request, $penerima, &$moveWarnings) {
                $nikAnak = (string) $request->input('nik_anak', '');
                if ($nikAnak !== '' && $nikAnak === (string) $penerima->nik) {
                    $validator->errors()->add('nik_anak', 'NIK anak pendamping tidak boleh sama dengan NIK ibu.');
                }
                if ($request->filled('tanggal_lahir_anak')) {
                    try {
                        $childDob = Carbon::parse($request->input('tanggal_lahir_anak'));
                        if ($penerima->tanggal_lahir && $childDob->lte($penerima->tanggal_lahir)) {
                            $validator->errors()->add('tanggal_lahir_anak', 'Tanggal lahir anak harus setelah tanggal lahir ibu.');
                        } elseif ($childDob->lt(now()->subMonths(24)->startOfDay())) {
                            $moveWarnings[] = 'Usia anak pendamping sudah melebihi 2 tahun (aturan template Excel Ibu Menyusui). Disarankan lanjut pindahkan ke kategori Batita.';
                        }
                    } catch (\Throwable) {
                    }
                }
            });
            $validatedMove = $moveValidator->validate();
            $companionData = [
                'hpht' => null,
                'nama_anak' => ! empty($validatedMove['nama_anak']) ? mb_strtoupper(trim($validatedMove['nama_anak'])) : null,
                'nik_anak' => $validatedMove['nik_anak'] ?? null,
                'tanggal_lahir_anak' => $validatedMove['tanggal_lahir_anak'] ?? null,
                'lila_anak' => isset($validatedMove['lila_anak']) && $validatedMove['lila_anak'] !== '' ? (string) $validatedMove['lila_anak'] : null,
            ];
        } elseif ($sourceKategori->kode === 'busui' && in_array($targetKode, ['batita', 'balita'], true)) {
            $namaAnak = trim((string) ($request->input('nama_anak') ?: $penerima->nama_anak));
            $nikAnak = preg_replace('/\D/', '', (string) ($request->input('nik_anak') ?: $penerima->nik_anak));
            $tglLahirAnak = $request->input('tanggal_lahir_anak') ?: $penerima->tanggal_lahir_anak?->format('Y-m-d');
            $lilaAnak = $request->filled('lila_anak') ? (string) $request->input('lila_anak') : $penerima->lila_anak;
            $jkAnak = strtoupper(trim((string) $request->input('jenis_kelamin_anak', '')));
            if (! in_array($jkAnak, ['L', 'P'], true) && strlen($nikAnak) === 16) {
                $jkAnak = ((int) substr($nikAnak, 6, 2)) > 40 ? 'P' : 'L';
            }

            $childValidator = Validator::make([
                'nama_anak' => $namaAnak,
                'nik_anak' => $nikAnak,
                'tanggal_lahir_anak' => $tglLahirAnak,
                'jenis_kelamin_anak' => $jkAnak,
                'lila_anak' => $lilaAnak,
            ], [
                'nama_anak' => ['required', 'string', 'max:255'],
                'nik_anak' => ['required', 'digits:16', Rule::unique('penerima', 'nik')->ignore($penerima->id)],
                'tanggal_lahir_anak' => ['required', 'date', 'before_or_equal:today'],
                'jenis_kelamin_anak' => ['required', Rule::in(['L', 'P'])],
                'lila_anak' => ['nullable', 'numeric', 'min:0'],
            ], [
                'nama_anak.required' => 'Data nama anak pendamping wajib dilengkapi sebelum dilanjutkan ke ' . $targetKategori->nama . '.',
                'nik_anak.required' => 'Data NIK anak pendamping wajib dilengkapi sebelum dilanjutkan ke ' . $targetKategori->nama . '.',
                'nik_anak.digits' => 'NIK anak pendamping harus tepat 16 digit angka.',
                'nik_anak.unique' => 'NIK anak tersebut sudah terdaftar sebagai penerima manfaat.',
                'tanggal_lahir_anak.required' => 'Tanggal lahir anak pendamping wajib dilengkapi.',
                'jenis_kelamin_anak.required' => 'Jenis kelamin anak wajib dipilih.',
            ]);

            $moveWarnings = [];
            $childValidator->after(function ($validator) use ($nikAnak, $tglLahirAnak, $jkAnak, $penerima, $targetKode, &$moveWarnings) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }
                if ($nikAnak === (string) $penerima->nik) {
                    $validator->errors()->add('nik_anak', 'NIK anak tidak boleh sama dengan NIK ibu.');
                    return;
                }
                try {
                    $childDob = Carbon::parse($tglLahirAnak);
                    $expectedSeg = Penerima::expectedDobSegmentFrom($childDob, $jkAnak);
                    $actualSeg = substr($nikAnak, 6, 6);
                    if ($actualSeg !== $expectedSeg) {
                        $moveWarnings[] = "Digit 7–12 NIK anak ({$actualSeg}) belum sesuai Tgl Lahir & JK anak (seharusnya {$expectedSeg}).";
                    }
                    if ($childDob->gt(now()->subMonths(6)->endOfDay())) {
                        $moveWarnings[] = 'Usia anak masih di bawah 6 bulan (aturan template Excel: minimal 6 bulan).';
                    } elseif ($childDob->lte(now()->subMonths(60)->startOfDay())) {
                        $moveWarnings[] = 'Usia anak melebihi batas 59 bulan (aturan template Excel POS - Balita).';
                    } elseif ($targetKode === 'batita' && $childDob->lte(now()->subMonths(36)->startOfDay())) {
                        $moveWarnings[] = 'Usia anak sudah mencapai ≥ 3 tahun. Disarankan lanjut pindahkan dari Batita ke kategori Balita agar data terstruktur.';
                    }
                } catch (\Throwable) {
                }
            });

            $validatedChild = $childValidator->validate();

            $companionData = [
                'nik' => $validatedChild['nik_anak'],
                'nama' => mb_strtoupper($validatedChild['nama_anak']),
                'tanggal_lahir' => $validatedChild['tanggal_lahir_anak'],
                'jenis_kelamin' => $validatedChild['jenis_kelamin_anak'],
                'hpht' => null,
                'lila' => $validatedChild['lila_anak'] !== null && $validatedChild['lila_anak'] !== '' ? (string) $validatedChild['lila_anak'] : null,
                'nama_ibu' => mb_strtoupper($penerima->nama),
                'nik_ibu' => $penerima->nik,
                'tanggal_lahir_ibu' => $penerima->tanggal_lahir?->format('Y-m-d'),
                'nama_anak' => null,
                'nik_anak' => null,
                'tanggal_lahir_anak' => null,
                'lila_anak' => null,
            ];
        }

        DB::transaction(function () use ($penerima, $sourceKategori, $targetKategori, $companionData) {
            $sourceKolomMap = $sourceKategori->kolomAktif()
                ->keyBy('id');
            $targetKolomByName = $targetKategori->kolomAktif()
                ->keyBy(fn ($k) => strtolower(trim($k->nama_kolom)));

            $existingValues = $penerima->nilaiKolom()->get();
            foreach ($existingValues as $nilaiRow) {
                $srcKolom = $sourceKolomMap->get($nilaiRow->kolom_id);
                if (! $srcKolom || $srcKolom->kategori_id === null) {
                    continue;
                }

                $nameKey = strtolower(trim($srcKolom->nama_kolom));
                $targetKolom = $targetKolomByName->get($nameKey);
                if ($targetKolom && $targetKolom->id !== $srcKolom->id) {
                    NilaiKolomDinamis::updateOrCreate(
                        ['penerima_id' => $penerima->id, 'kolom_id' => $targetKolom->id],
                        ['nilai' => $nilaiRow->nilai]
                    );
                }

                $nilaiRow->delete();
            }

            $penerima->update(array_merge([
                'kategori_id' => $targetKategori->id,
            ], $companionData));
            $this->syncMasterIbuFromPenerima($penerima->fresh(), $targetKategori->kode);
        });

        ActivityLog::record(
            'penerima.move',
            "Memindahkan 1 data dari {$sourceKategori->nama} ke {$targetKategori->nama}",
            (int) $penerima->dusun_id
        );

        $redirect = redirect()
            ->route('penerima.index', ['kategori' => $kategori])
            ->with('success', "Data {$penerima->nama} berhasil dipindahkan dari {$sourceKategori->nama} ke {$targetKategori->nama}.");

        if (! empty($moveWarnings)) {
            $redirect->with('warning', 'Catatan perbaikan data: ' . implode(' ', $moveWarnings));
        }

        return $redirect;
    }

    public function destroy(Request $request, string $kategori, Penerima $penerima)
    {
        $user = $request->user();
        if ($user->isPetugasDusun()) {
            abort_unless((bool) $user->dusun_id && (int) $penerima->dusun_id === (int) $user->dusun_id, 403);
        }

        $kategoriModel = KategoriPenerima::findByKodeOrFail($kategori);
        abort_unless($penerima->kategori_id === $kategoriModel->id, 404);

        $nama = $penerima->nama;
        $dusunId = (int) $penerima->dusun_id;
        $penerima->delete();
        PortalController::clearPublicStatsCache();
        ActivityLog::record('penerima.delete', "Menghapus 1 data {$kategoriModel->nama}", $dusunId);

        return redirect()
            ->route('penerima.index', ['kategori' => $kategori])
            ->with('success', "Data {$nama} berhasil dihapus.");
    }

    public function bulkDestroy(Request $request, string $kategori)
    {
        $user = $request->user();
        $scopedDusunId = null;
        if ($user->isPetugasDusun()) {
            abort_unless((bool) $user->dusun_id, 403, 'Akun petugas belum terhubung ke dusun manapun.');
            $scopedDusunId = (int) $user->dusun_id;
        }

        $kategoriModel = KategoriPenerima::findByKodeOrFail($kategori);
        $mode = $request->input('mode', 'selected');

        if (! in_array($mode, ['selected', 'all'], true)) {
            return redirect()
                ->route('penerima.index', ['kategori' => $kategori])
                ->with('error', 'Mode penghapusan tidak valid.');
        }

        if ($mode === 'selected') {
            $validated = $request->validate([
                'ids' => ['required', 'array', 'min:1'],
                'ids.*' => ['integer'],
            ], [
                'ids.required' => 'Pilih minimal satu data untuk dihapus.',
                'ids.min' => 'Pilih minimal satu data untuk dihapus.',
            ]);

            $targetIds = Penerima::where('kategori_id', $kategoriModel->id)
                ->when($scopedDusunId !== null, fn ($q) => $q->where('dusun_id', $scopedDusunId))
                ->whereIn('id', $validated['ids'])
                ->pluck('id');
        } else {
            if (strtoupper(trim((string) $request->input('confirm_text', ''))) !== 'HAPUS') {
                return redirect()
                    ->route('penerima.index', ['kategori' => $kategori])
                    ->with('error', 'Verifikasi gagal. Ketik HAPUS untuk menghapus semua data.');
            }

            $query = Penerima::where('kategori_id', $kategoriModel->id);

            if ($scopedDusunId !== null) {
                $query->where('dusun_id', $scopedDusunId);
            } elseif ($dusunId = $request->input('dusun_id')) {
                $query->where('dusun_id', $dusunId);
            }

            if ($search = trim((string) $request->input('q', ''))) {
                $escaped = addcslashes($search, '%_\\');
                $query->where(function ($q) use ($escaped) {
                    $q->where('nama', 'like', "%{$escaped}%")
                        ->orWhere('nik', 'like', "%{$escaped}%")
                        ->orWhere('nama_ibu', 'like', "%{$escaped}%")
                        ->orWhere('nik_ibu', 'like', "%{$escaped}%")
                        ->orWhere('nama_anak', 'like', "%{$escaped}%")
                        ->orWhere('nik_anak', 'like', "%{$escaped}%");
                });
            }

            if ($jk = $request->input('jenis_kelamin')) {
                if (in_array($jk, ['L', 'P'], true)) {
                    $query->where('jenis_kelamin', $jk);
                }
            }

            $statusValidasi = $request->input('status_validasi');
            if (in_array($statusValidasi, ['bermasalah', 'merah', 'kuning', 'valid'], true)) {
                $targetIds = collect($this->matchingValidationIds($query, $kategoriModel->kode, $statusValidasi));
            } else {
                $targetIds = $query->pluck('id');
            }
        }

        if ($targetIds->isEmpty()) {
            return redirect()
                ->route('penerima.index', ['kategori' => $kategori])
                ->with('error', 'Tidak ada data yang dipilih untuk dihapus.');
        }

        $deletedCount = 0;
        DB::transaction(function () use ($targetIds, &$deletedCount) {
            foreach ($targetIds->chunk(500) as $chunkIds) {
                NilaiKolomDinamis::whereIn('penerima_id', $chunkIds)->delete();
                $deletedCount += Penerima::whereIn('id', $chunkIds)->delete();
            }
        });
        PortalController::clearPublicStatsCache();
        ActivityLog::record(
            'penerima.bulk_delete',
            "Menghapus massal {$deletedCount} data {$kategoriModel->nama} (mode: {$mode})",
            $scopedDusunId ?? ($request->filled('dusun_id') ? (int) $request->input('dusun_id') : null)
        );

        return redirect()
            ->route('penerima.index', ['kategori' => $kategori])
            ->with('success', "{$deletedCount} data {$kategoriModel->nama} berhasil dihapus.");
    }

    public function template(Request $request, string $kategori)
    {
        $user = $request->user();
        if ($user->isPetugasDusun()) {
            abort_unless((bool) $user->dusun_id, 403, 'Akun petugas belum terhubung ke dusun manapun.');
        }

        $kategoriModel = KategoriPenerima::findByKodeOrFail($kategori);

        return $this->importService->buildTemplateDownload($kategoriModel);
    }

    public function import(Request $request, string $kategori)
    {
        $user = $request->user();
        $isPetugas = $user->isPetugasDusun();
        if ($isPetugas) {
            abort_unless((bool) $user->dusun_id, 403, 'Akun petugas belum terhubung ke dusun manapun.');
            $request->merge(['dusun_id' => $user->dusun_id]);
        }

        $kategoriModel = KategoriPenerima::findByKodeOrFail($kategori);
        $tempDir = storage_path('app/private/temp_imports');
        $this->importService->cleanupStaleTempImports($tempDir);
        $tempFilePath = null;
        $isPendingConfirm = $request->filled('pending_import_token');

        if ($isPendingConfirm) {
            $token = (string) $request->input('pending_import_token', '');
            $sessionToken = (string) $request->session()->pull('pending_import_owner_token', '');
            $isValidToken = ctype_xdigit($token)
                && strlen($token) === 32
                && $sessionToken !== ''
                && hash_equals($sessionToken, $token);
            $tempFilePath = $isValidToken ? ($tempDir . DIRECTORY_SEPARATOR . $token . '.xlsx') : null;

            if ($request->boolean('cancel_import')) {
                if ($tempFilePath && is_file($tempFilePath)) {
                    @unlink($tempFilePath);
                }

                return redirect()
                    ->route('penerima.index', ['kategori' => $kategori])
                    ->with('info', 'Import Excel dibatalkan.');
            }

            $request->validate(['dusun_id' => ['required', 'exists:dusun,id']]);

            if (! $isValidToken || ! $tempFilePath || ! is_file($tempFilePath)) {
                return redirect()
                    ->route('penerima.index', ['kategori' => $kategori])
                    ->with('error', 'Sesi file import tidak valid atau sudah kedaluwarsa. Silakan unggah ulang file Excel.');
            }

            $filePath = $tempFilePath;
        } else {
            $request->validate([
                'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
                'dusun_id' => ['required', 'exists:dusun,id'],
            ], [
                'file.required' => 'File Excel wajib dipilih.',
                'file.mimes' => 'Format file harus .xlsx atau .xls.',
                'dusun_id.required' => 'Dusun tujuan wajib dipilih.',
            ]);

            $filePath = $request->file('file')->getRealPath();
        }

        $spreadsheet = $this->importService->loadSpreadsheet($filePath);
        $targetDusunId = $isPetugas ? (int) $user->dusun_id : (int) $request->input('dusun_id');

        if ($this->importService->isTemplate04Workbook($spreadsheet)) {
            $result = $this->importService->importTemplate04($spreadsheet, $targetDusunId, $isPetugas);
            $spreadsheet->disconnectWorksheets();
            if ($tempFilePath && is_file($tempFilePath)) {
                @unlink($tempFilePath);
            }

            $redirect = redirect()
                ->route('penerima.index', ['kategori' => $kategori])
                ->with('success', $result['message']);

            if (! empty($result['skipped_other_dusun'])) {
                $redirect->with('warning', "{$result['skipped_other_dusun']} data dilewati karena NIK sudah terdaftar pada dusun lain.");
            }

            return $redirect;
        }

        // Petugas dusun tidak boleh mengubah skema kolom dinamis global
        $autoCreateKolom = $isPetugas ? false : $request->boolean('auto_create_kolom');
        $skipMissingKolom = $request->boolean('skip_missing_kolom');
        $importAllSheets = $request->boolean('import_all_sheets', true);

        $sheetTargets = $this->importService->resolveImportSheets($spreadsheet, $kategoriModel, $importAllSheets);

        if (! $isPendingConfirm && ! $autoCreateKolom && ! $skipMissingKolom) {
            $detectedMissing = $this->importService->findMissingDynamicColumns($sheetTargets);
            if (! empty($detectedMissing)) {
                $spreadsheet->disconnectWorksheets();
                if (! is_dir($tempDir)) {
                    mkdir($tempDir, 0755, true);
                }
                $token = bin2hex(random_bytes(16));
                copy($filePath, $tempDir . DIRECTORY_SEPARATOR . $token . '.xlsx');
                $request->session()->put('pending_import_owner_token', $token);

                return redirect()
                    ->route('penerima.index', ['kategori' => $kategori])
                    ->with('pending_import', [
                        'token' => $token,
                        'dusun_id' => $targetDusunId,
                        'import_all_sheets' => $importAllSheets,
                        'missing_columns' => $detectedMissing,
                    ]);
            }
        }

        $result = $this->importService->importLegacySheets($sheetTargets, $targetDusunId, $autoCreateKolom, $isPetugas);
        $spreadsheet->disconnectWorksheets();

        if ($tempFilePath && is_file($tempFilePath)) {
            @unlink($tempFilePath);
        }

        ActivityLog::record(
            'penerima.import',
            "Import Excel ({$kategoriModel->nama}): {$result['message']}",
            (int) $targetDusunId
        );

        $redirect = redirect()
            ->route('penerima.index', ['kategori' => $kategori])
            ->with('success', $result['message']);

        if (! empty($result['auto_created'])) {
            $redirect->with('info', 'Kolom dinamis baru otomatis ditambahkan ke sistem: ' . implode(', ', $result['auto_created']) . '.');
        }

        $warnings = [];
        if (! empty($result['missing'])) {
            $warnings[] = 'Kolom dinamis belum terdaftar dilewati: ' . implode(', ', $result['missing']) . '.';
        }
        if (! empty($result['skipped_other_dusun'])) {
            $warnings[] = "{$result['skipped_other_dusun']} data dilewati karena NIK sudah terdaftar pada dusun lain.";
        }
        if (! empty($warnings)) {
            $redirect->with('warning', implode(' ', $warnings));
        }

        return $redirect;
    }

    private function extractCategoryCompanionFields(string $kodeKategori, array $validated): array
    {
        return [
            'hpht' => $kodeKategori === 'bumil' ? ($validated['hpht'] ?? null) : null,
            'lila' => isset($validated['lila']) && $validated['lila'] !== '' ? (string) $validated['lila'] : null,
            'nama_anak' => $kodeKategori === 'busui' && ! empty($validated['nama_anak'])
                ? mb_strtoupper(trim($validated['nama_anak']))
                : null,
            'nik_anak' => $kodeKategori === 'busui' ? ($validated['nik_anak'] ?? null) : null,
            'tanggal_lahir_anak' => $kodeKategori === 'busui' ? ($validated['tanggal_lahir_anak'] ?? null) : null,
            'lila_anak' => $kodeKategori === 'busui' && isset($validated['lila_anak']) && $validated['lila_anak'] !== ''
                ? (string) $validated['lila_anak']
                : null,
            'nama_ibu' => in_array($kodeKategori, ['batita', 'balita'], true) && ! empty($validated['nama_ibu'])
                ? mb_strtoupper(trim($validated['nama_ibu']))
                : null,
            'nik_ibu' => in_array($kodeKategori, ['batita', 'balita'], true) ? ($validated['nik_ibu'] ?? null) : null,
            'tanggal_lahir_ibu' => in_array($kodeKategori, ['batita', 'balita'], true) ? ($validated['tanggal_lahir_ibu'] ?? null) : null,
        ];
    }

    private function syncMasterIbuFromPenerima(Penerima $penerima, string $kodeKategori): void
    {
        $restrictCrossDusun = auth()->user()?->isPetugasDusun() ?? false;

        if (in_array($kodeKategori, ['bumil', 'busui'], true)) {
            MasterIbu::syncFromData(
                (int) $penerima->dusun_id,
                $penerima->nik,
                $penerima->nama,
                $penerima->tanggal_lahir?->format('Y-m-d'),
                $restrictCrossDusun
            );
        } elseif (in_array($kodeKategori, ['batita', 'balita'], true) && $penerima->nik_ibu && $penerima->nama_ibu) {
            MasterIbu::syncFromData(
                (int) $penerima->dusun_id,
                $penerima->nik_ibu,
                $penerima->nama_ibu,
                $penerima->tanggal_lahir_ibu?->format('Y-m-d'),
                $restrictCrossDusun
            );
        }
    }

    private function syncHphtBetweenFieldAndDynamic(Penerima $penerima, KategoriPenerima $kategoriModel, $kolomList, array $validated): void
    {
        if ($kategoriModel->kode !== 'bumil') {
            return;
        }

        $hphtKolom = $kolomList->first(fn ($k) => strtolower(trim($k->nama_kolom)) === 'hpht');
        if (! $hphtKolom) {
            return;
        }

        $hphtDirect = $validated['hpht'] ?? null;
        $hphtDynamic = $validated['kolom'][$hphtKolom->id] ?? null;

        if ($hphtDirect && ! $hphtDynamic) {
            NilaiKolomDinamis::updateOrCreate(
                ['penerima_id' => $penerima->id, 'kolom_id' => $hphtKolom->id],
                ['nilai' => $hphtDirect]
            );
        } elseif (! $hphtDirect && $hphtDynamic) {
            $penerima->update(['hpht' => $hphtDynamic]);
        }
    }

    private function validatePenerima(Request $request, KategoriPenerima $kategoriModel, $kolomList, ?int $ignoreId = null): array
    {
        $allowedJk = in_array($kategoriModel->kode, ['bumil', 'busui'], true) ? ['P'] : ['L', 'P'];

        $rules = [
            'dusun_id' => ['required', 'exists:dusun,id'],
            'nik' => [
                'required',
                'digits:16',
                Rule::unique('penerima', 'nik')->ignore($ignoreId),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['required', Rule::in($allowedJk)],
            'hpht' => ['nullable', 'date', 'before_or_equal:today'],
            'lila' => ['nullable', 'numeric', 'min:0'],
            'nama_anak' => ['nullable', 'string', 'max:255'],
            'nik_anak' => ['nullable', 'digits:16'],
            'tanggal_lahir_anak' => ['nullable', 'date', 'before_or_equal:today'],
            'lila_anak' => ['nullable', 'numeric', 'min:0'],
            'nama_ibu' => ['nullable', 'string', 'max:255'],
            'nik_ibu' => ['nullable', 'digits:16'],
            'tanggal_lahir_ibu' => ['nullable', 'date', 'before_or_equal:today'],
            'kolom' => ['nullable', 'array'],
        ];

        $messages = [
            'dusun_id.required' => 'Dusun wajib dipilih.',
            'nik.required' => 'NIK / NISN wajib diisi.',
            'nik.digits' => 'NIK / NISN harus tepat 16 digit angka.',
            'nik.unique' => 'NIK / NISN sudah terdaftar di sistem.',
            'nama.required' => 'Nama penerima wajib diisi.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh di masa depan.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.in' => in_array($kategoriModel->kode, ['bumil', 'busui'], true)
                ? "Kategori {$kategoriModel->nama} hanya untuk jenis kelamin Perempuan (P)."
                : 'Jenis kelamin harus L atau P.',
            'hpht.date' => 'HPHT harus berupa tanggal yang valid.',
            'nik_anak.digits' => 'NIK anak pendamping harus tepat 16 digit angka.',
            'tanggal_lahir_anak.date' => 'Tanggal lahir anak harus berupa tanggal yang valid.',
            'nik_ibu.digits' => 'NIK ibu harus tepat 16 digit angka.',
        ];

        foreach ($kolomList as $kolom) {
            $fieldRules = [$kolom->wajib ? 'required' : 'nullable'];
            if ($kolom->tipe_data === 'number') {
                $fieldRules[] = 'numeric';
                $fieldRules[] = 'min:0';
            } elseif ($kolom->tipe_data === 'date') {
                $fieldRules[] = 'date';
            } elseif ($kolom->tipe_data === 'select' && ! empty($kolom->opsiList())) {
                $fieldRules[] = Rule::in($kolom->opsiList());
            } else {
                $fieldRules[] = 'string';
                $fieldRules[] = 'max:255';
            }

            $rules["kolom.{$kolom->id}"] = $fieldRules;
            $messages["kolom.{$kolom->id}.required"] = "Kolom {$kolom->nama_kolom} wajib diisi.";
            $messages["kolom.{$kolom->id}.numeric"] = "Kolom {$kolom->nama_kolom} harus berupa angka.";
            $messages["kolom.{$kolom->id}.date"] = "Kolom {$kolom->nama_kolom} harus berupa tanggal yang valid.";
        }

        $validator = Validator::make($request->all(), $rules, $messages);

        $validator->after(function ($validator) use ($request, $kategoriModel) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $nik = (string) $request->input('nik', '');
            $jk = strtoupper((string) $request->input('jenis_kelamin', ''));
            $dobRaw = $request->input('tanggal_lahir');

            try {
                $dob = Carbon::parse($dobRaw);
            } catch (\Throwable) {
                return;
            }

            // 1. NIK penerima tidak boleh sama dengan NIK anak/ibu (ketidakcocokan digit 7-12 tetap boleh disimpan dengan peringatan)
            $nikAnak = (string) $request->input('nik_anak', '');
            if ($nikAnak !== '' && $nikAnak === $nik) {
                $validator->errors()->add('nik_anak', 'NIK anak pendamping tidak boleh sama dengan NIK ibu.');
            }
            $nikIbu = (string) $request->input('nik_ibu', '');
            if ($nikIbu !== '' && $nikIbu === $nik) {
                $validator->errors()->add('nik_ibu', 'NIK ibu tidak boleh sama dengan NIK penerima.');
            }

            // 2. Tanggal lahir anak pendamping Ibu Menyusui tidak mungkin lebih awal/sama dengan tanggal lahir ibu
            // Catatan: batas usia template Excel (6-59 bln, anak Busui <= 24 bln, HPHT <= 11 bln, Batita >= 3 thn)
            // tidak lagi memblokir simpan — data tetap disimpan lalu diberi peringatan pindah kategori.
            if ($kategoriModel->kode === 'busui' && $request->filled('tanggal_lahir_anak')) {
                try {
                    $childDob = Carbon::parse($request->input('tanggal_lahir_anak'));
                    if ($childDob->lte($dob)) {
                        $validator->errors()->add(
                            'tanggal_lahir_anak',
                            'Tanggal lahir anak pendamping harus setelah tanggal lahir ibu. Pastikan Tanggal Lahir Ibu dan Tanggal Lahir Anak tidak tertukar.'
                        );
                    }
                } catch (\Throwable) {
                }
            }
        });

        return $validator->validate();
    }

    private function collectCategoryAgeWarnings(KategoriPenerima $kategoriModel, array $validated): array
    {
        $warnings = [];
        $kode = $kategoriModel->kode;

        try {
            $dob = ! empty($validated['tanggal_lahir']) ? Carbon::parse($validated['tanggal_lahir']) : null;
        } catch (\Throwable) {
            $dob = null;
        }

        if ($dob && $dob->gt(now()->subMonths(6)->endOfDay())) {
            $ageLabel = Penerima::formatAgeWithMonths($dob, true) ?? '< 6 bln';
            if (in_array($kode, ['bumil', 'busui'], true)) {
                $warnings[] = "Usia penerima ({$ageLabel}) di bawah 6 bulan (aturan template Excel: minimal 6 bulan). Pastikan Tanggal Lahir Ibu yang diisi, bukan tanggal lahir anak.";
            } else {
                $warnings[] = "Usia anak ({$ageLabel}) masih di bawah 6 bulan (aturan template Excel: minimal 6 bulan). Data tetap tersimpan dengan peringatan.";
            }
        }

        if ($kode === 'bumil' && ! empty($validated['hpht'])) {
            try {
                $hpht = Carbon::parse($validated['hpht']);
                if ($hpht->lt(now()->subMonths(11)->startOfDay())) {
                    $warnings[] = 'HPHT melebihi batas 11 bulan ke belakang (aturan template Excel). Jika sudah melahirkan, disarankan pindahkan data ke kategori Ibu Menyusui.';
                }
            } catch (\Throwable) {
            }
        } elseif ($kode === 'busui' && ! empty($validated['tanggal_lahir_anak'])) {
            try {
                $childDob = Carbon::parse($validated['tanggal_lahir_anak']);
                if ($childDob->lt(now()->subMonths(24)->startOfDay())) {
                    $childAgeLabel = Penerima::formatAgeWithMonths($childDob, true) ?? '> 2 thn';
                    if ($childDob->lte(now()->subMonths(36)->startOfDay())) {
                        $warnings[] = "Usia anak pendamping ({$childAgeLabel}) sudah melebihi 2 tahun (aturan template Excel Ibu Menyusui) dan sudah mencapai ≥ 3 tahun. Disarankan segera pindahkan ke kategori Batita lalu lanjutkan ke Balita.";
                    } else {
                        $warnings[] = "Usia anak pendamping ({$childAgeLabel}) sudah melebihi 2 tahun (aturan template Excel Ibu Menyusui). Disarankan segera pindahkan ke kategori Batita.";
                    }
                }
            } catch (\Throwable) {
            }
        } elseif ($kode === 'batita' && $dob) {
            $ageLabel = Penerima::formatAgeWithMonths($dob, true) ?? '';
            if ($dob->lte(now()->subMonths(60)->startOfDay())) {
                $warnings[] = "Usia anak ({$ageLabel}) sudah mencapai ≥ 5 tahun / melebihi batas 59 bulan (aturan template Excel POS - Balita).";
            } elseif ($dob->lte(now()->subMonths(36)->startOfDay())) {
                $warnings[] = "Usia anak ({$ageLabel}) sudah mencapai ≥ 3 tahun. Disarankan pindahkan dari Batita ke kategori Balita agar data terstruktur (saat export Excel tetap mengikuti aturan POS - Balita).";
            }
        } elseif ($kode === 'balita' && $dob) {
            if ($dob->lte(now()->subMonths(60)->startOfDay())) {
                $ageLabel = Penerima::formatAgeWithMonths($dob, true) ?? '≥ 5 thn';
                $warnings[] = "Usia anak ({$ageLabel}) sudah mencapai ≥ 5 tahun / melebihi batas 59 bulan (aturan template Excel POS - Balita).";
            }
        }

        return $warnings;
    }

    private function collectNikMismatchWarnings(array $validated): array
    {
        $warnings = [];

        $nik = (string) ($validated['nik'] ?? '');
        $jk = strtoupper((string) ($validated['jenis_kelamin'] ?? ''));
        $dobRaw = $validated['tanggal_lahir'] ?? null;

        if (preg_match('/^\d{16}$/', $nik) && $dobRaw && in_array($jk, ['L', 'P'], true)) {
            try {
                $dob = Carbon::parse($dobRaw);
                $expected = Penerima::expectedDobSegmentFrom($dob, $jk);
                $actual = substr($nik, 6, 6);
                if ($actual !== $expected) {
                    $warnings[] = "Digit ke-7 s/d 12 NIK penerima ({$actual}) tidak sesuai Tanggal Lahir/JK (seharusnya {$expected}).";
                }
            } catch (\Throwable) {
            }
        }

        $nikIbu = (string) ($validated['nik_ibu'] ?? '');
        $dobIbuRaw = $validated['tanggal_lahir_ibu'] ?? null;
        if (preg_match('/^\d{16}$/', $nikIbu) && $dobIbuRaw) {
            try {
                $ibuDob = Carbon::parse($dobIbuRaw);
                $expectedIbu = Penerima::expectedDobSegmentFrom($ibuDob, 'P');
                $actualIbu = substr($nikIbu, 6, 6);
                if ($actualIbu !== $expectedIbu) {
                    $warnings[] = "Digit ke-7 s/d 12 NIK ibu ({$actualIbu}) tidak sesuai Tanggal Lahir Ibu (seharusnya {$expectedIbu}).";
                }
            } catch (\Throwable) {
            }
        }

        $nikAnak = (string) ($validated['nik_anak'] ?? '');
        $dobAnakRaw = $validated['tanggal_lahir_anak'] ?? null;
        if (preg_match('/^\d{16}$/', $nikAnak) && $dobAnakRaw) {
            try {
                $anakDob = Carbon::parse($dobAnakRaw);
                $expectedL = Penerima::expectedDobSegmentFrom($anakDob, 'L');
                $expectedP = Penerima::expectedDobSegmentFrom($anakDob, 'P');
                $actualAnak = substr($nikAnak, 6, 6);
                if ($actualAnak !== $expectedL && $actualAnak !== $expectedP) {
                    $warnings[] = "Digit ke-7 s/d 12 NIK anak ({$actualAnak}) tidak sesuai Tanggal Lahir Anak (seharusnya {$expectedL} untuk L atau {$expectedP} untuk P).";
                }
            } catch (\Throwable) {
            }
        }

        return $warnings;
    }

    private function syncDynamicValues(Penerima $penerima, $kolomList, array $values): void
    {
        foreach ($kolomList as $kolom) {
            $val = $values[$kolom->id] ?? null;
            if ($val === null || $val === '') {
                NilaiKolomDinamis::where('penerima_id', $penerima->id)
                    ->where('kolom_id', $kolom->id)
                    ->delete();
                continue;
            }

            NilaiKolomDinamis::updateOrCreate(
                [
                    'penerima_id' => $penerima->id,
                    'kolom_id' => $kolom->id,
                ],
                ['nilai' => (string) $val]
            );
        }
    }

    private function matchingValidationIds($baseQuery, string $kodeKategori, string $statusValidasi): array
    {
        $ids = [];
        $cursor = (clone $baseQuery)
            ->select([
                'id', 'nik', 'tanggal_lahir', 'jenis_kelamin', 'hpht',
                'nama_anak', 'nik_anak', 'tanggal_lahir_anak',
                'nama_ibu', 'nik_ibu', 'tanggal_lahir_ibu',
            ])
            ->orderByDesc('id')
            ->cursor();

        foreach ($cursor as $item) {
            $severity = $item->validationSeverity($kodeKategori);
            $matches = match ($statusValidasi) {
                'merah' => $severity === 'danger',
                'kuning' => $severity === 'warning',
                'bermasalah' => $severity !== 'success',
                default => $severity === 'success',
            };

            if ($matches) {
                $ids[] = $item->id;
            }
        }

        return $ids;
    }
}
