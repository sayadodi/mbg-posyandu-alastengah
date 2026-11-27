<?php

namespace App\Http\Controllers;

use App\Models\Dusun;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DusunController extends Controller
{
    public function index()
    {
        $dusunList = Dusun::withCount(['penerima', 'masterIbu'])->orderBy('nama')->get();

        return view('dusun.index', compact('dusunList'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100', 'unique:dusun,nama'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'nama.required' => 'Nama dusun wajib diisi.',
            'nama.unique' => 'Nama dusun sudah terdaftar.',
        ]);

        Dusun::create($validated);

        return redirect()
            ->route('dusun.index')
            ->with('success', "Dusun {$validated['nama']} berhasil ditambahkan.");
    }

    public function update(Request $request, Dusun $dusun)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('dusun', 'nama')->ignore($dusun->id)],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'nama.required' => 'Nama dusun wajib diisi.',
            'nama.unique' => 'Nama dusun sudah digunakan.',
        ]);

        $dusun->update($validated);

        return redirect()
            ->route('dusun.index')
            ->with('success', "Dusun {$dusun->nama} berhasil diperbarui.");
    }

    public function destroy(Dusun $dusun)
    {
        if ($dusun->penerima()->exists() || $dusun->masterIbu()->exists()) {
            return redirect()
                ->route('dusun.index')
                ->with('error', "Dusun {$dusun->nama} tidak dapat dihapus karena masih memiliki data penerima atau arsip Master Ibu.");
        }

        $nama = $dusun->nama;
        $dusun->delete();

        return redirect()
            ->route('dusun.index')
            ->with('success', "Dusun {$nama} berhasil dihapus.");
    }
}

