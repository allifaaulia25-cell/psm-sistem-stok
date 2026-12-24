<?php

namespace App\Http\Controllers\Ppic;

use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\PenyesuaianStok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RusakController extends Controller
{
    public function store(Request $request, BahanBaku $bahanBaku)
    {
        $data = $request->validate([
            'qty'        => ['required', 'integer', 'min:1', 'max:1000000'],
            'tanggal'    => ['required', 'date', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'qty.required'            => 'Jumlah rusak wajib diisi.',
            'qty.min'                 => 'Jumlah rusak minimal 1.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
        ]);

        $gagal = null;
        DB::transaction(function () use ($bahanBaku, $data, $request, &$gagal) {
            $bahan = BahanBaku::whereKey($bahanBaku->id)->lockForUpdate()->firstOrFail();

            if ($data['qty'] > $bahan->stok) {
                $gagal = "Jumlah rusak ({$data['qty']}) melebihi stok saat ini ({$bahan->stok}).";
                return;
            }

            PenyesuaianStok::create([
                'bahan_baku_id' => $bahan->id,
                'jenis'         => 'rusak',
                'qty'           => $data['qty'],
                'tanggal'       => $data['tanggal'],
                'keterangan'    => $data['keterangan'] ?? null,
                'dicatat_oleh'  => $request->user()->id,
            ]);
        });

        if ($gagal) return back()->withInput()->with('gagal', $gagal);

        return back()->with('sukses', 'Barang rusak berhasil dicatat.');
    }

    public function update(Request $request, PenyesuaianStok $penyesuaian)
    {
        abort_unless($penyesuaian->jenis === 'rusak', 404);

        $hariIni = now('Asia/Jakarta')->toDateString();
        $data = $request->validate([
            'qty'        => ['required', 'integer', 'min:1', 'max:1000000'],
            'tanggal'    => ['required', 'date', "before_or_equal:{$hariIni}"],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], ['tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan.']);

        $gagal = null;
        DB::transaction(function () use ($penyesuaian, $data, &$gagal) {
            $bahan = BahanBaku::whereKey($penyesuaian->bahan_baku_id)->lockForUpdate()->firstOrFail();
            $catatan = PenyesuaianStok::whereKey($penyesuaian->id)->lockForUpdate()->firstOrFail();
            abort_unless($catatan->jenis === 'rusak', 404);

            $stokTersedia = $bahan->stok + (int) $catatan->qty;
            if ((int) $data['qty'] > $stokTersedia) {
                $gagal = "Jumlah rusak ({$data['qty']}) melebihi stok yang tersedia ({$stokTersedia}).";
                return;
            }

            $catatan->update([
                'qty' => $data['qty'],
                'tanggal' => $data['tanggal'],
                'keterangan' => $data['keterangan'] ?? null,
            ]);
        });

        if ($gagal) return back()->withInput()->with('gagal', $gagal);

        return back()->with('sukses', 'Catatan barang rusak berhasil diperbarui.');
    }

    public function destroy(PenyesuaianStok $penyesuaian)
    {
        abort_unless($penyesuaian->jenis === 'rusak', 404);

        DB::transaction(function () use ($penyesuaian) {
            BahanBaku::whereKey($penyesuaian->bahan_baku_id)->lockForUpdate()->firstOrFail();
            $catatan = PenyesuaianStok::whereKey($penyesuaian->id)->lockForUpdate()->firstOrFail();
            abort_unless($catatan->jenis === 'rusak', 404);
            $catatan->delete();
        });

        return back()->with('sukses', 'Catatan barang rusak berhasil dihapus.');
    }
}
