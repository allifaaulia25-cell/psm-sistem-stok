<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\BarangMasuk;
use App\Models\PenyesuaianStok;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        return view('dashboard', [
            'data' => $this->susun($request),
            'realtimeUrl' => 'http://' . $request->getHost() . ':' . config('services.realtime.port'),
        ]);
    }

    public function stok(Request $request)
    {
        return response()->json($this->susun($request));
    }

    private function susun(Request $request): array
    {
        $hariIni = now('Asia/Jakarta')->toDateString();

        $dari = $this->tanggal($request->query('dari')) ?? $hariIni;
        $sampai = $this->tanggal($request->query('sampai')) ?? $hariIni;

        if ($dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $masuk = BarangMasuk::where('tanggal_datang', '<=', $sampai)
            ->get()
            ->groupBy('bahan_baku_id');

        $keluar = Voucher::where('status', 'selesai')
            ->where('tanggal_ambil', '<=', $sampai)
            ->get()
            ->groupBy('bahan_baku_id');

        $penyesuaian = PenyesuaianStok::where(function ($q) use ($sampai) {
            $q->where('jenis', 'stok_awal')
                ->orWhere('tanggal', '<=', $sampai);
        })
            ->get()
            ->groupBy('bahan_baku_id');

        $net = fn ($x) => in_array($x->jenis, ['rusak', 'selisih_kurang'])
            ? -$x->qty
            : $x->qty;

        $baris = BahanBaku::with(['supplier', 'kualitas'])
            ->where('is_active', true)
            ->get()
            ->map(function ($b) use (
                $masuk,
                $keluar,
                $penyesuaian,
                $dari,
                $sampai,
                $net
            ) {
                $m = $masuk->get($b->id, collect());
                $v = $keluar->get($b->id, collect());
                $a = $penyesuaian->get($b->id, collect());

                $mSebelum = $m->filter(
                    fn ($x) => $x->tanggal_datang->toDateString() < $dari
                );

                $mPeriode = $m->reject(
                    fn ($x) => $x->tanggal_datang->toDateString() < $dari
                );

                $vSebelum = $v->filter(
                    fn ($x) => $x->tanggal_ambil->toDateString() < $dari
                );

                $vPeriode = $v->reject(
                    fn ($x) => $x->tanggal_ambil->toDateString() < $dari
                );

                $lain = $a->where('jenis', '!=', 'stok_awal');

                $aSebelum = $lain
                    ->filter(fn ($x) => $x->tanggal->toDateString() < $dari)
                    ->sum($net);

                $aPeriode = $lain
                    ->reject(fn ($x) => $x->tanggal->toDateString() < $dari)
                    ->sum($net);

                $awal = $a->where('jenis', 'stok_awal')->sum('qty')
                    + $mSebelum->sum('qty')
                    - $vSebelum->sum('qty')
                    + $aSebelum;

                $datang = $mPeriode->sum('qty');

                $wip = $vPeriode->sum('qty');

                $terakhir = $mPeriode->sortByDesc('tanggal_datang')->first();

                $awalTampil = $awal;

                $stokAwalTercatat = $a->where('jenis', 'stok_awal');

                $belumAdaTransaksiSebelumnya =
                    $mSebelum->isEmpty()
                    && $vSebelum->isEmpty()
                    && $lain->isEmpty()
                    && $stokAwalTercatat->isEmpty();

                if ($belumAdaTransaksiSebelumnya && $mPeriode->isNotEmpty()) {
                    $masukPertama = $m->sortBy('tanggal_datang')->first();

                    if (
                        $masukPertama
                        && $masukPertama->tanggal_datang->toDateString() >= $dari
                        && $masukPertama->tanggal_datang->toDateString() <= $sampai
                    ) {
                        $tanggalPertama = $masukPertama->tanggal_datang->toDateString();

                        $awalTampil = $m
                            ->filter(
                                fn ($x) => $x->tanggal_datang->toDateString() === $tanggalPertama
                            )
                            ->sum('qty');
                    }
                }

                $akhir = $awal + $datang - $wip + $aPeriode;

                // RIWAYAT BARANG MASUK (+)
                $riwayatMasuk = $m->map(fn ($x) => [
                    'tanggal' => $x->tanggal_datang->toDateString(),
                    'waktu' => $x->created_at?->timestamp ?? 0,
                    'qty' => (int) $x->qty,
                    'sumber' => 'Barang masuk',
                ]);

                // RIWAYAT PENGAMBILAN WIP (-)
                $riwayatKeluar = $v->map(fn ($x) => [
                    'tanggal' => $x->tanggal_ambil->toDateString(),
                    'waktu' => $x->created_at?->timestamp ?? 0,
                    'qty' => -(int) $x->qty,
                    'sumber' => 'Pengambilan WIP',
                ]);

                // GABUNGKAN DAN URUTKAN DARI TRANSAKSI TERBARU
                $riwayat = $riwayatMasuk
                    ->concat($riwayatKeluar)
                    ->map(fn ($r) => $r + [
                        'periode' => $r['tanggal'] >= $dari
                            && $r['tanggal'] <= $sampai,
                    ])
                    ->sortByDesc('waktu')
                    ->values()
                    ->all();

                // TOTAL BERSIH PERGERAKAN
                $totalPergerakan = collect($riwayat)->sum('qty');

                return [
                    'id' => $b->id,
                    'supplier' => $b->supplier->nama,
                    'kode_barang' => $b->kode_barang,
                    'kualitas' => $b->kualitas->kode,
                    'p' => $b->panjang,
                    'l' => $b->lebar,

                    'tgl_datang' => $terakhir?->tanggal_datang->format('d/m/Y'),
                    'qty_datang' => $datang,

                    'awal' => $awalTampil,
                    'fisik' => $akhir,
                    'wip' => $wip,
                    'akhir' => $akhir,

                    'riwayat' => $riwayat,
                    'total_pergerakan' => $totalPergerakan,
                ];
            })
            ->sortBy([
                ['kode_barang', 'asc'],
                ['kualitas', 'asc'],
                ['p', 'asc'],
                ['l', 'asc'],
            ]);

        $supplier = $baris->groupBy('supplier')
            ->sortKeys()
            ->map(fn ($rows, $nama) => [
                'supplier' => $nama,
                'baris' => $rows->values()->all(),
                'total' => [
                    'qty_datang' => $rows->sum('qty_datang'),
                    'awal' => $rows->sum('awal'),
                    'fisik' => $rows->sum('fisik'),
                    'wip' => $rows->sum('wip'),
                    'akhir' => $rows->sum('akhir'),
                ],
            ])
            ->values()
            ->all();

        return [
            'dari' => $dari,
            'sampai' => $sampai,
            'supplier' => $supplier,
        ];
    }

    private function tanggal(?string $nilai): ?string
    {
        if (! $nilai || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $nilai)->toDateString() === $nilai
                ? $nilai
                : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
