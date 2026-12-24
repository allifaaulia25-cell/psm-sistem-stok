<?php

namespace App\Http\Controllers\Ppic;

use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VoucherController extends Controller
{
    public function index(Request $request)
    {
        $semuaVoucher = Voucher::with([
            'bahanBaku.supplier',
            'bahanBaku.kualitas',
            'pencatat'
        ])
            ->orderByDesc('tanggal_ambil')
            ->orderByDesc('id')
            ->get();

        $suppliers = $semuaVoucher
            ->map(fn ($voucher) => $voucher->bahanBaku?->supplier)
            ->filter()
            ->unique('id')
            ->sortBy('nama')
            ->values();

        $supplierAktif = (string) $request->query('supplier', 'semua');

        $daftarVoucher = $supplierAktif === 'semua'
            ? $semuaVoucher
            : $semuaVoucher->filter(
                fn ($voucher) =>
                    (string) $voucher->bahanBaku?->supplier_id === $supplierAktif
            )->values();

        return view('ppic.voucher.index', compact(
            'daftarVoucher',
            'suppliers',
            'supplierAktif'
        ));
    }

    public function create()
    {
        $bahanList = BahanBaku::with(['supplier', 'kualitas'])
            ->denganStok()
            ->orderBy('panjang')
            ->orderBy('lebar')
            ->get()
            ->map(fn ($b) => [
                'id' => (string) $b->id,
                'supplier_id' => (string) $b->supplier_id,
                'supplier' => $b->supplier->nama,
                'kualitas_id' => (string) $b->kualitas_id,
                'kualitas' => $b->kualitas->kode,
                'ukuran' => "{$b->panjang} × {$b->lebar}",
                'kode_barang' => $b->kode_barang,
                'stok' => $b->stok,
            ])
            ->values();

        $usulanNomor = 'V-' . str_pad(
            (string) ((int) Voucher::max('id') + 1),
            4,
            '0',
            STR_PAD_LEFT
        );

        return view('ppic.voucher.create', compact('bahanList', 'usulanNomor'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'no_voucher' => Str::upper(trim((string) $request->input('no_voucher'))),

            // Item dikirim sebagai daftar: item[]. Kartu item yang dibiarkan kosong diabaikan.
            'item' => collect((array) $request->input('item', []))
                ->map(fn ($i) => trim((string) $i))
                ->filter(fn ($i) => $i !== '')
                ->values()
                ->all(),
        ]);

        $hariIni = now('Asia/Jakarta')->toDateString();

        $data = $request->validate([
            'no_voucher' => [
                'required',
                'string',
                'max:50',
                'unique:voucher,no_voucher'
            ],
            'bahan_baku_id' => [
                'required',
                'integer',
                'exists:bahan_baku,id'
            ],
            'qty' => [
                'required',
                'integer',
                'min:1',
                'max:1000000'
            ],
            'item' => [
                'required',
                'array',
                'min:1',
                'max:50'
            ],
            'item.*' => [
                'string',
                'max:255'
            ],
            'tanggal_ambil' => [
                'required',
                'date',
                "before_or_equal:{$hariIni}"
            ],
            'nama_pengambil' => [
                'required',
                'string',
                'max:255'
            ],
            'catatan' => [
                'nullable',
                'string',
                'max:1000'
            ],
        ], [
            'no_voucher.unique' => 'Nomor voucher ini sudah pernah dipakai.',
            'bahan_baku_id.required' => 'Pilih supplier, kualitas, dan ukuran sampai lengkap.',
            'item.required' => 'Item wajib diisi.',
            'item.min' => 'Item wajib diisi.',
        ]);

        $voucher = DB::transaction(function () use ($request, $data) {
            // Kunci stok agar tidak diambil bersamaan
            $bahan = BahanBaku::lockForUpdate()
                ->findOrFail($data['bahan_baku_id']);

            if ($data['qty'] > $bahan->stok) {
                throw ValidationException::withMessages([
                    'qty' => "Stok tidak cukup. Stok tersedia: {$bahan->stok}.",
                ]);
            }

            return Voucher::create($data + [
                'status' => 'selesai',
                'dicatat_oleh' => $request->user()->id,
            ]);
        });

        // cetak_url dan cetak_no dipakai halaman daftar untuk memunculkan pop up cetak
        return redirect()->route('ppic.voucher.index')
            ->with('sukses', "Voucher {$voucher->no_voucher} berhasil disimpan.")
            ->with('cetak_url', route('ppic.voucher.cetak', $voucher))
            ->with('cetak_no', $voucher->no_voucher);
    }

    public function cetak(Voucher $voucher)
    {
        $voucher->load(['bahanBaku.supplier', 'bahanBaku.kualitas', 'pencatat']);

        return view('ppic.voucher.cetak', compact('voucher'));
    }

    public function batal(Request $request, Voucher $voucher)
    {
        $data = $request->validate([
            'alasan_batal' => [
                'required',
                'string',
                'max:255'
            ],
        ], [
            'alasan_batal.required' => 'Alasan pembatalan wajib diisi.',
        ]);

        if ($voucher->status === 'dibatalkan') {
            return redirect()->route('ppic.voucher.index')
                ->with('gagal', "Voucher {$voucher->no_voucher} sudah dibatalkan sebelumnya.");
        }

        $voucher->update([
            'status' => 'dibatalkan',
            'alasan_batal' => $data['alasan_batal'],
        ]);

        return redirect()->route('ppic.voucher.index')
            ->with('sukses', "Voucher {$voucher->no_voucher} dibatalkan, stok dikembalikan.");
    }
}