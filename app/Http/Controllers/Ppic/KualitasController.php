<?php

namespace App\Http\Controllers\Ppic;

use App\Http\Controllers\Controller;
use App\Models\Kualitas;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class KualitasController extends Controller
{
    public function index()
    {
        $daftarKualitas = Kualitas::orderBy('kode')->get();

        return view('ppic.kualitas.index', compact('daftarKualitas'));
    }

    public function create()
    {
        $kualitas = new Kualitas();

        return view('ppic.kualitas.create', compact('kualitas'));
    }

    public function store(Request $request)
    {
        $kualitas = Kualitas::create($this->validasi($request));

        return redirect()->route('ppic.kualitas.index')
            ->with('sukses', "Kualitas {$kualitas->kode} berhasil ditambahkan.");
    }

    public function edit(Kualitas $kualitas)
    {
        return view('ppic.kualitas.edit', compact('kualitas'));
    }

    public function update(Request $request, Kualitas $kualitas)
    {
        $kualitas->update($this->validasi($request, $kualitas));

        return redirect()->route('ppic.kualitas.index')
            ->with('sukses', "Kualitas {$kualitas->kode} berhasil diperbarui.");
    }

    public function destroy(Kualitas $kualitas)
    {
        if ($kualitas->bahanBaku()->exists()) {
            return back()->with('gagal', "Kualitas {$kualitas->kode} sudah dipakai di Bahan Baku, jadi tidak bisa dihapus.");
        }

        $kualitas->delete();

        return redirect()->route('ppic.kualitas.index')
            ->with('sukses', "Kualitas {$kualitas->kode} berhasil dihapus.");
    }

    private function validasi(Request $request, ?Kualitas $kualitas = null): array
    {
        $request->merge(['kode' => Str::upper(trim((string) $request->input('kode')))]);

        return $request->validate([
            'kode' => ['required', 'string', 'max:100', Rule::unique('kualitas', 'kode')->ignore($kualitas?->id)],
        ]);
    }
}