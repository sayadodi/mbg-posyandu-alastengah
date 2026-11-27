<?php

namespace App\Http\Controllers;

use App\Models\KategoriPenerima;
use App\Models\KolomDinamis;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KolomDinamisController extends Controller
{
    public function index(Request $request)
    {
        $kategoriList = KategoriPenerima::allCached();
        $filterKategori = $request->query('kategori_id');

        $query = KolomDinamis::with('kategori')
            ->orderByRaw('CASE WHEN kategori_id IS NULL THEN 0 ELSE kategori_id END')
            ->orderBy('urutan')
            ->orderBy('id');

        if ($filterKategori === 'global') {
            $query->whereNull('kategori_id');
        } elseif ($filterKategori !== null && $filterKategori !== '') {
            $query->where('kategori_id', $filterKategori);
        }

        $kolomList = $query->get();

        return view('kolom.index', compact('kolomList', 'kategoriList', 'filterKategori'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateKolom($request);

        KolomDinamis::create($validated);

        return redirect()
            ->route('kolom.index')
            ->with('success', "Kolom '{$validated['nama_kolom']}' berhasil ditambahkan.");
    }

    public function update(Request $request, KolomDinamis $kolom)
    {
        $validated = $this->validateKolom($request);

        $kolom->update($validated);

        return redirect()
            ->route('kolom.index')
            ->with('success', "Kolom '{$kolom->nama_kolom}' berhasil diperbarui.");
    }

    public function destroy(KolomDinamis $kolom)
    {
        $nama = $kolom->nama_kolom;
        $kolom->delete();

        return redirect()
            ->route('kolom.index')
            ->with('success', "Kolom '{$nama}' beserta seluruh nilainya berhasil dihapus.");
    }

    private function validateKolom(Request $request): array
    {
        $validated = $request->validate([
            'kategori_id' => ['nullable', 'exists:kategori_penerima,id'],
            'nama_kolom' => ['required', 'string', 'max:100'],
            'tipe_data' => ['required', Rule::in(['text', 'number', 'date', 'select'])],
            'opsi' => ['nullable', 'string', 'max:1000', 'required_if:tipe_data,select'],
            'wajib' => ['nullable', 'boolean'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'nama_kolom.required' => 'Nama kolom wajib diisi.',
            'tipe_data.required' => 'Tipe data wajib dipilih.',
            'opsi.required_if' => 'Daftar opsi wajib diisi jika tipe data adalah Pilihan (Select).',
        ]);

        $validated['kategori_id'] = $validated['kategori_id'] ?: null;
        $validated['wajib'] = $request->boolean('wajib');
        $validated['urutan'] = (int) ($validated['urutan'] ?? 0);
        if ($validated['tipe_data'] !== 'select') {
            $validated['opsi'] = null;
        }

        return $validated;
    }
}

