<?php

namespace App\Http\Controllers\Ppic;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    public function index()
    {
        $suppliers = Supplier::orderBy('nama')->get();

        return view('ppic.supplier.index', compact('suppliers'));
    }

    public function create()
    {
        $supplier = new Supplier();

        return view('ppic.supplier.create', compact('supplier'));
    }

    public function store(Request $request)
    {
        Supplier::create($this->validasi($request) + ['is_active' => true]);

        return redirect()->route('ppic.supplier.index')->with('sukses', 'Supplier ditambahkan.');
    }

    public function edit(Supplier $supplier)
    {
        return view('ppic.supplier.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $supplier->update($this->validasi($request, $supplier));

        return redirect()->route('ppic.supplier.index')->with('sukses', 'Supplier diperbarui.');
    }

    public function destroy(Supplier $supplier)
    {
        // Supplier yang masih punya bahan baku tidak boleh dihapus agar riwayat stok dan voucher tidak hilang
        if ($supplier->bahanBaku()->exists()) {
            return redirect()->route('ppic.supplier.index')
                ->with('gagal', "Supplier {$supplier->nama} masih punya bahan baku, jadi tidak bisa dihapus. Hapus bahan bakunya dulu.");
        }

        $supplier->delete();

        return redirect()->route('ppic.supplier.index')
            ->with('sukses', "Supplier {$supplier->nama} dihapus.");
    }

    private function validasi(Request $request, ?Supplier $supplier = null): array
    {
        $request->merge(['kode' => Str::upper((string) $request->input('kode'))]);

        return $request->validate([
            'kode' => ['required', 'string', 'max:10', Rule::unique('suppliers', 'kode')->ignore($supplier?->id)],
            'nama' => ['required', 'string', 'max:255'],
            'nama_kontak' => ['nullable', 'string', 'max:30'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string'],
        ]);
    }
}