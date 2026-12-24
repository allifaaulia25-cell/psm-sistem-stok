<?php

namespace App\Http\Controllers\Ppic;

use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\BarangMasuk;
use App\Models\Kualitas;
use App\Models\PenyesuaianStok;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BahanBakuController extends Controller
{
    public function index()
    {
        $daftarBahan = BahanBaku::with(['supplier', 'kualitas'])
            ->denganStok()
            ->orderBy('kualitas_id')
            ->orderBy('panjang')
            ->orderBy('lebar')
            ->get();

        $suppliers = Supplier::where('is_active', true)
            ->orWhereIn('id', $daftarBahan->pluck('supplier_id'))
            ->orderBy('nama')
            ->get();

        $perSupplier = $daftarBahan->groupBy('supplier_id');

        return view('ppic.bahan-baku.index', compact('suppliers', 'perSupplier'));
    }

    public function create()
    {
        return view('ppic.bahan-baku.create', $this->dataForm(new BahanBaku()));
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $hariIni = now('Asia/Jakarta')->toDateString();

        $stok = $request->validate([
            'stok_awal' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'qty_datang' => ['nullable', 'required_with:tanggal_datang', 'integer', 'min:1', 'max:1000000'],
            'tanggal_datang' => ['nullable', 'required_with:qty_datang', 'date', "before_or_equal:{$hariIni}"],
        ]);

        $bahan = DB::transaction(function () use ($request, $data, $stok, $hariIni) {
            $bahan = BahanBaku::create($data);

            if (isset($stok['stok_awal'])) {
                PenyesuaianStok::create([
                    'bahan_baku_id' => $bahan->id,
                    'jenis' => 'stok_awal',
                    'qty' => $stok['stok_awal'],
                    'tanggal' => $hariIni,
                    'dicatat_oleh' => $request->user()->id,
                ]);
            }

            if (isset($stok['qty_datang'])) {
                BarangMasuk::create([
                    'bahan_baku_id' => $bahan->id,
                    'tanggal_datang' => $stok['tanggal_datang'],
                    'qty' => $stok['qty_datang'],
                    'dicatat_oleh' => $request->user()->id,
                ]);
            }

            return $bahan;
        });

        return redirect()->route('ppic.bahan-baku.index')
            ->with('sukses', "Bahan {$bahan->kode_barang} berhasil ditambahkan.");
    }

    public function edit(BahanBaku $bahanBaku)
    {
        return view('ppic.bahan-baku.edit', $this->dataForm($bahanBaku));
    }

    public function update(Request $request, BahanBaku $bahanBaku)
    {
        $data = $this->validasi($request, $bahanBaku);

        $koreksi = $request->validate([
            'koreksi_jenis' => ['nullable', Rule::in(['masuk', 'awal'])],
            'koreksi_id' => ['nullable', 'integer'],
            'koreksi_qty' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ]);

        $catatan = null;

        if (isset($koreksi['koreksi_jenis'], $koreksi['koreksi_id'], $koreksi['koreksi_qty'])) {
            $catatan = $koreksi['koreksi_jenis'] === 'masuk'
                ? $bahanBaku->barangMasuk()->whereKey($koreksi['koreksi_id'])->first()
                : $bahanBaku->penyesuaianStok()
                    ->where('jenis', 'stok_awal')
                    ->whereKey($koreksi['koreksi_id'])
                    ->first();
        }

        if ($catatan) {
            $perubahan = (int) $koreksi['koreksi_qty'] - $catatan->qty;

            if ($this->stokSekarang($bahanBaku) + $perubahan < 0) {
                return back()->withInput()->withErrors([
                    'koreksi_qty' => 'Koreksi ditolak: stok akan menjadi minus karena sudah ada pengambilan atau barang rusak.',
                ]);
            }
        }

        DB::transaction(function () use ($bahanBaku, $data, $catatan, $koreksi) {
            $bahanBaku->update($data);

            if ($catatan) {
                $catatan->update([
                    'qty' => $koreksi['koreksi_qty'],
                ]);
            }
        });

        return redirect()->route('ppic.bahan-baku.index')
            ->with('sukses', "Bahan {$bahanBaku->kode_barang} berhasil diperbarui.");
    }

    public function destroy(BahanBaku $bahanBaku)
    {
        if ($bahanBaku->voucher()->exists()) {
            return redirect()->route('ppic.bahan-baku.index')
                ->with('gagal', "Bahan {$bahanBaku->kode_barang} sudah dipakai di Voucher, jadi tidak bisa dihapus.");
        }

        DB::transaction(function () use ($bahanBaku) {
            $bahanBaku->barangMasuk()->delete();
            $bahanBaku->penyesuaianStok()->delete();
            $bahanBaku->delete();
        });

        return redirect()->route('ppic.bahan-baku.index')
            ->with('sukses', "Bahan {$bahanBaku->kode_barang} berhasil dihapus.");
    }

    private function stokSekarang(BahanBaku $bahan): int
    {
        $penyesuaian = fn (string $jenis) => (int) $bahan->penyesuaianStok()
            ->where('jenis', $jenis)
            ->sum('qty');

        return $penyesuaian('stok_awal')
            + (int) $bahan->barangMasuk()->sum('qty')
            - (int) $bahan->voucher()->where('status', 'selesai')->sum('qty')
            - $penyesuaian('rusak')
            - $penyesuaian('selisih_kurang')
            + $penyesuaian('selisih_lebih');
    }

    private function catatanTerakhir(BahanBaku $bahan): ?array
    {
        if (! $bahan->exists) {
            return null;
        }

        $masuk = $bahan->barangMasuk()
            ->orderByDesc('id')
            ->first();

        $awal = $bahan->penyesuaianStok()
            ->where('jenis', 'stok_awal')
            ->orderByDesc('id')
            ->first();

        if ($masuk && $awal) {
            $pakaiMasuk = ($masuk->created_at ?? $masuk->tanggal_datang)
                >= ($awal->created_at ?? $awal->tanggal);
        } else {
            $pakaiMasuk = (bool) $masuk;
        }

        $catatan = $pakaiMasuk ? $masuk : $awal;

        if (! $catatan) {
            return null;
        }

        return [
            'jenis' => $pakaiMasuk ? 'masuk' : 'awal',
            'judul' => $pakaiMasuk ? 'Barang masuk' : 'Stok awal',
            'id' => $catatan->id,
            'qty' => $catatan->qty,

            // Detail tanggal
            'tanggal' => $pakaiMasuk
                ? \Carbon\Carbon::parse($catatan->tanggal_datang)->format('d/m/Y')
                : \Carbon\Carbon::parse($catatan->tanggal)->format('d/m/Y'),

            // Detail surat jalan
            'surat_jalan' => $pakaiMasuk
                ? ($catatan->no_surat_jalan ?: '-')
                : '-',
        ];
    }

    private function dataForm(BahanBaku $bahan): array
    {
        $suppliers = Supplier::where('is_active', true)
            ->orWhere('id', $bahan->supplier_id)
            ->orderBy('nama')
            ->get();

        $kodeUsulan = [];

        foreach ($suppliers as $s) {
            $kodeUsulan[$s->id] = [Str::upper($s->kode) . '-SHEET'];
        }

        return [
            'bahan' => $bahan,
            'suppliers' => $suppliers,
            'daftarKualitas' => Kualitas::orderBy('kode')->get(),
            'kodeUsulan' => $kodeUsulan,
            'catatanTerakhir' => $this->catatanTerakhir($bahan),
        ];
    }

    private function validasi(Request $request, ?BahanBaku $bahan = null): array
    {
        $request->merge([
            'kode_barang' => Str::upper(trim((string) $request->input('kode_barang'))),
        ]);

        $unik = Rule::unique('bahan_baku', 'lebar')
            ->where(fn ($query) => $query
                ->where('supplier_id', $request->input('supplier_id'))
                ->where('kualitas_id', $request->input('kualitas_id'))
                ->where('panjang', $request->input('panjang')))
            ->ignore($bahan?->id);

        return $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'kualitas_id' => ['required', 'integer', 'exists:kualitas,id'],
            'kode_barang' => ['required', 'string', 'max:50'],
            'panjang' => ['required', 'integer', 'min:1', 'max:65535'],
            'lebar' => ['required', 'integer', 'min:1', 'max:65535', $unik],
        ], [
            'kualitas_id.exists' => 'Kualitas yang dipilih tidak tersedia.',
            'lebar.unique' => 'Bahan dengan supplier, kualitas, dan ukuran ini sudah ada.',
        ]);
    }
}
