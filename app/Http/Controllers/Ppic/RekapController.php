<?php

namespace App\Http\Controllers\Ppic;

use App\Http\Controllers\Controller;
use App\Models\BahanBaku;
use App\Models\BarangMasuk;
use App\Models\PenyesuaianStok;
use App\Models\Supplier;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapController extends Controller
{
    public function index(Request $request)
    {
        [$dari, $sampai] = $this->rentang($request);

        return view('ppic.rekap.index', [
            'dari' => $dari,
            'sampai' => $sampai,
            'kelompok' => $this->susun($dari, $sampai),
        ]);
    }

    public function unduh(Request $request): StreamedResponse
    {
        [$dari, $sampai] = $this->rentang($request);

        $buku = new Spreadsheet();
        $periode = 'Periode ' . Carbon::parse($dari)->format('d/m/Y')
            . ' - ' . Carbon::parse($sampai)->format('d/m/Y');

        foreach (array_values($this->susun($dari, $sampai)) as $i => $data) {
            $this->buatSheet($i === 0 ? $buku->getActiveSheet() : $buku->createSheet(), $data, $periode);
        }

        $buku->setActiveSheetIndex(0);

        return response()->streamDownload(
            fn () => (new Xlsx($buku))->save('php://output'),
            "rekap-stok_{$dari}_sd_{$sampai}.xlsx",
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    private function susun(string $dari, string $sampai): array
    {
        $sebelum = Carbon::parse($dari)->subDay()->toDateString();

        $stok = ['awal' => $this->total(PenyesuaianStok::class, 'tanggal', null, $sampai, ['jenis' => 'stok_awal'])];

        foreach (['S' => [null, $sebelum], '' => [$dari, $sampai]] as $akhiran => [$d, $s]) {
            $stok['masuk' . $akhiran] = $this->total(BarangMasuk::class, 'tanggal_datang', $d, $s);
            $stok['keluar' . $akhiran] = $this->total(Voucher::class, 'tanggal_ambil', $d, $s, ['status' => 'selesai']);

            foreach (['rusak' => 'rusak', 'kurang' => 'selisih_kurang', 'lebih' => 'selisih_lebih'] as $kunci => $jenis) {
                $stok[$kunci . $akhiran] = $this->total(PenyesuaianStok::class, 'tanggal', $d, $s, ['jenis' => $jenis]);
            }
        }

        $masuk = BarangMasuk::whereBetween('tanggal_datang', [$dari, $sampai])
            ->orderBy('tanggal_datang')->orderBy('id')->get()->groupBy('bahan_baku_id');

        $awalPeriode = PenyesuaianStok::where('jenis', 'stok_awal')
            ->whereBetween('tanggal', [$dari, $sampai])->get()->groupBy('bahan_baku_id');

        $bahan = BahanBaku::with('kualitas')
            ->orderBy('kualitas_id')->orderBy('panjang')->orderBy('lebar')->get();

        $suppliers = Supplier::where('is_active', true)
            ->orWhereIn('id', $bahan->pluck('supplier_id'))
            ->orderBy('nama')->get();

        return $suppliers->map(fn ($sup) => [
            'id' => $sup->id,
            'supplier' => $sup->nama,
            'baris' => $bahan->where('supplier_id', $sup->id)->values()
                ->map(fn ($b) => $this->hitungBaris($b, $stok, $masuk, $awalPeriode))->all(),
        ])->all();
    }

    private function hitungBaris($b, array $s, Collection $masuk, Collection $awalPeriode): array
    {
        $id = $b->id;
        $n = fn ($k) => (int) ($s[$k][$id] ?? 0);

        $adaRiwayat = $n('awal') > 0
            || collect(['masukS', 'keluarS', 'rusakS', 'kurangS', 'lebihS'])->contains(fn ($k) => isset($s[$k][$id]));

        $awal = $n('awal') + $n('masukS') - $n('keluarS') - $n('rusakS') - $n('kurangS') + $n('lebihS');
        $otomatis = 0;

        if (! $adaRiwayat && $pertama = $masuk->get($id)?->first()) {
            $otomatis = $awal = (int) $pertama->qty;
        }

        $tglDatang = $masuk->get($id, collect())->pluck('tanggal_datang')
            ->merge($awalPeriode->get($id, collect())->pluck('tanggal'))
            ->map(fn ($t) => Carbon::parse($t)->toDateString())
            ->unique()->sort()
            ->map(fn ($t) => Carbon::parse($t)->format('d/m/Y'))
            ->implode(', ');

        $selisih = $n('lebih') - $n('kurang');

        return [
            'kode' => $b->kode_barang,
            'kualitas' => $b->kualitas->kode,
            'p' => $b->panjang,
            'l' => $b->lebar,
            'awal' => $awal,
            'masuk' => $n('masuk'),
            'tgl_datang' => $tglDatang,
            'keluar' => $n('keluar'),
            'rusak' => $n('rusak'),
            'selisih' => $selisih,
            'akhir' => $awal + $n('masuk') - $otomatis - $n('keluar') - $n('rusak') + $selisih,
        ];
    }

    private function total(string $model, string $kolom, ?string $dari, ?string $sampai, array $where = []): Collection
    {
        return $model::query()
            ->where($where)
            ->when($dari, fn ($q) => $q->where($kolom, '>=', $dari))
            ->when($sampai, fn ($q) => $q->where($kolom, '<=', $sampai))
            ->selectRaw('bahan_baku_id, SUM(qty) as total')
            ->groupBy('bahan_baku_id')
            ->pluck('total', 'bahan_baku_id');
    }

    private function buatSheet($sheet, array $data, string $periode): void
    {
        $akhir = max(6, count($data['baris']) + 5);

        $sheet->setTitle(mb_substr(trim(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $data['supplier'])) ?: 'Sheet', 0, 31));
        $sheet->setCellValue('A1', 'Rekap Stok Gudang Bahan Baku - ' . $data['supplier']);
        $sheet->setCellValue('A2', $periode);
        $sheet->mergeCells('A1:L1');
        $sheet->mergeCells('A2:L2');
        $sheet->getStyle('A1:L2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->fromArray([
            'NO', 'CODE BARANG', 'KWALITAS', 'UKURAN', null, 'STOK AWAL', 'BARANG MASUK',
            'TANGGAL DATANG', 'PENGAMBILAN WIP', 'RUSAK', 'SELISIH FISIK', 'STOK AKHIR',
        ], null, 'A4');
        $sheet->fromArray(['P', 'L'], null, 'D5');
        $sheet->mergeCells('D4:E4');

        foreach (array_diff(range('A', 'L'), ['D', 'E']) as $kol) {
            $sheet->mergeCells("{$kol}4:{$kol}5");
        }

        foreach ($data['baris'] as $i => $b) {
            $r = $i + 6;

            $sheet->fromArray([
                $i + 1, $b['kode'], $b['kualitas'], $b['p'], $b['l'], $b['awal'], $b['masuk'],
                $b['tgl_datang'], $b['keluar'], $b['rusak'], $b['selisih'], $b['akhir'],
            ], null, "A{$r}");

            if ($b['akhir'] <= 0) {
                $sheet->getStyle("L{$r}")->getFont()->getColor()->setARGB('FFDC2626');
            }
        }

        $sheet->getStyle('A4:L5')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFD1D5DB']],
        ]);

        $sheet->getStyle("A4:L{$akhir}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF000000']]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);

        $sheet->getStyle("L6:L{$akhir}")->getFont()->setBold(true);

        foreach (['G', 'I', 'J'] as $kol) {
            $sheet->getStyle("{$kol}6:{$kol}{$akhir}")->getNumberFormat()->setFormatCode('0;-0;;@');
        }

        $sheet->getStyle("K6:K{$akhir}")->getNumberFormat()->setFormatCode('+0;-0;;@');

        $lebar = [6, 26, 24, 9, 9, 12, 15, 18, 18, 10, 15, 13];
        foreach (range('A', 'L') as $i => $kol) {
            $sheet->getColumnDimension($kol)->setWidth($lebar[$i]);
        }

        $sheet->freezePane('A6');
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setFitToPage(true)->setFitToWidth(1)->setFitToHeight(0);
    }

    private function rentang(Request $request): array
    {
        $hariIni = now('Asia/Jakarta');

        $data = $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ]);

        $dari = $data['dari'] ?? $hariIni->copy()->startOfMonth()->toDateString();
        $sampai = $data['sampai'] ?? $hariIni->toDateString();

        return [min($dari, $sampai), $sampai];
    }
}