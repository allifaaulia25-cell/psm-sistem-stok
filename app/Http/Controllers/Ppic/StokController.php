<?php

namespace App\Http\Controllers\Ppic;

use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\BarangMasuk;
use App\Models\PenyesuaianStok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StokController extends Controller
{
    private const LABEL_JENIS = [
        'stok_awal'      => 'Stok awal',
        'rusak'          => 'Barang rusak',
        'selisih_kurang' => 'Selisih kurang',
        'selisih_lebih'  => 'Selisih lebih',
    ];

    public function show(BahanBaku $bahanBaku)
    {
        $bahanBaku->load(['supplier', 'kualitas']);

        $masuk = $bahanBaku->barangMasuk()->with('pencatat')->get()->toBase()
            ->map(fn ($m) => [
                'waktu' => $m->created_at,
                'tanggal' => $m->tanggal_datang,
                'jenis' => 'Barang masuk',
                'jumlah' => '+' . $m->qty,
                'qty_raw' => (int) $m->qty,
                'keterangan' => $m->no_surat_jalan ? "Surat jalan: {$m->no_surat_jalan}" : '-',
                'detail_edit' => $m->no_surat_jalan,
                'pencatat' => $m->pencatat?->name ?? 'Sistem',
                'masuk_id' => $m->id,
                'rusak_id' => null,
            ]);

        $penyesuaian = $bahanBaku->penyesuaianStok()->with('pencatat')->get()->toBase()
            ->map(fn ($p) => [
                'waktu' => $p->created_at,
                'tanggal' => $p->tanggal,
                'jenis' => self::LABEL_JENIS[$p->jenis] ?? ucfirst(str_replace('_', ' ', $p->jenis)),
                'jumlah' => (in_array($p->jenis, ['rusak', 'selisih_kurang']) ? '-' : '+') . $p->qty,
                'qty_raw' => (int) $p->qty,
                'keterangan' => $p->keterangan ?: '-',
                'detail_edit' => $p->keterangan,
                'pencatat' => $p->pencatat?->name ?? 'Sistem',
                'masuk_id' => null,
                'rusak_id' => $p->jenis === 'rusak' ? $p->id : null,
            ]);

        $keluar = $bahanBaku->voucher()->where('status', 'selesai')->with('pencatat')->get()->toBase()
            ->map(fn ($v) => [
                'waktu' => $v->created_at,
                'tanggal' => $v->tanggal_ambil,
                'jenis' => 'Pengambilan WIP',
                'jumlah' => '-' . $v->qty,
                'qty_raw' => (int) $v->qty,
                'keterangan' => "Voucher {$v->no_voucher}",
                'detail_edit' => null,
                'pencatat' => $v->pencatat?->name ?? 'Sistem',
                'masuk_id' => null,
                'rusak_id' => null,
            ]);

        $riwayat = $masuk->concat($penyesuaian)->concat($keluar)->sortByDesc('waktu')->values();

        return view('ppic.stok.show', ['bahan' => $bahanBaku, 'riwayat' => $riwayat]);
    }

    public function masuk(Request $request, BahanBaku $bahanBaku)
    {
        $hariIni = now('Asia/Jakarta')->toDateString();

        $data = $request->validate([
            'tanggal'        => ['required', 'date', "before_or_equal:{$hariIni}"],
            'qty_datang'     => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'no_surat_jalan' => ['nullable', 'string', 'max:100'],
            'qty_rusak'      => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'keterangan'     => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
        ]);

        $datang = (int) ($data['qty_datang'] ?? 0);
        $rusak  = (int) ($data['qty_rusak'] ?? 0);

        if ($datang === 0 && $rusak === 0) {
            return back()->withInput()
                ->with('gagal', 'Isi QTY datang atau QTY rusak, minimal salah satu.');
        }

        $gagal = null;

        DB::transaction(function () use ($request, $bahanBaku, $data, $datang, $rusak, &$gagal) {
            $bahan = BahanBaku::whereKey($bahanBaku->id)->lockForUpdate()->firstOrFail();

            if ($rusak > $bahan->stok + $datang) {
                $tersedia = $bahan->stok + $datang;
                $gagal = "Jumlah rusak ({$rusak}) melebihi stok yang tersedia ({$tersedia}).";
                return;
            }

            if ($datang > 0) {
                BarangMasuk::create([
                    'bahan_baku_id'  => $bahan->id,
                    'tanggal_datang' => $data['tanggal'],
                    'qty'            => $datang,
                    'no_surat_jalan' => $data['no_surat_jalan'] ?? null,
                    'dicatat_oleh'   => $request->user()->id,
                ]);
            }

            if ($rusak > 0) {
                PenyesuaianStok::create([
                    'bahan_baku_id' => $bahan->id,
                    'jenis'         => 'rusak',
                    'qty'           => $rusak,
                    'tanggal'       => $data['tanggal'],
                    'keterangan'    => $data['keterangan'] ?? null,
                    'dicatat_oleh'  => $request->user()->id,
                ]);
            }
        });

        if ($gagal) {
            return back()->withInput()->with('gagal', $gagal);
        }

        $bagian = [];
        if ($datang > 0) $bagian[] = "barang masuk {$datang}";
        if ($rusak > 0) $bagian[] = "rusak {$rusak}";

        return redirect()->route('ppic.stok.show', $bahanBaku)
            ->with('sukses', ucfirst(implode(' dan ', $bagian)) . ' berhasil disimpan.');
    }

    public function updateMasuk(Request $request, BarangMasuk $barangMasuk)
    {
        $hariIni = now('Asia/Jakarta')->toDateString();
        $data = $request->validate([
            'tanggal'        => ['required', 'date', "before_or_equal:{$hariIni}"],
            'qty'            => ['required', 'integer', 'min:1', 'max:1000000'],
            'no_surat_jalan' => ['nullable', 'string', 'max:100'],
        ], ['tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan.']);

        $gagal = null;
        DB::transaction(function () use ($barangMasuk, $data, &$gagal) {
            $bahan = BahanBaku::whereKey($barangMasuk->bahan_baku_id)->lockForUpdate()->firstOrFail();
            $catatan = BarangMasuk::whereKey($barangMasuk->id)->lockForUpdate()->firstOrFail();
            $stokSetelahEdit = $bahan->stok - (int) $catatan->qty + (int) $data['qty'];

            if ($stokSetelahEdit < 0) {
                $gagal = 'Jumlah barang masuk tidak bisa dikurangi karena sebagian stok sudah digunakan. Stok akan menjadi minus.';
                return;
            }

            $catatan->update([
                'tanggal_datang' => $data['tanggal'],
                'qty' => $data['qty'],
                'no_surat_jalan' => $data['no_surat_jalan'] ?? null,
            ]);
        });

        if ($gagal) return back()->withInput()->with('gagal', $gagal);

        return back()->with('sukses', 'Data barang masuk berhasil diperbarui.');
    }

    public function destroyMasuk(BarangMasuk $barangMasuk)
    {
        $gagal = null;
        DB::transaction(function () use ($barangMasuk, &$gagal) {
            $bahan = BahanBaku::whereKey($barangMasuk->bahan_baku_id)->lockForUpdate()->firstOrFail();
            $catatan = BarangMasuk::whereKey($barangMasuk->id)->lockForUpdate()->firstOrFail();

            if ($bahan->stok - (int) $catatan->qty < 0) {
                $gagal = 'Barang masuk tidak bisa dihapus karena stoknya sudah digunakan dalam transaksi lain.';
                return;
            }

            $catatan->delete();
        });

        if ($gagal) return back()->with('gagal', $gagal);

        return back()->with('sukses', 'Catatan barang masuk berhasil dihapus.');
    }
}
