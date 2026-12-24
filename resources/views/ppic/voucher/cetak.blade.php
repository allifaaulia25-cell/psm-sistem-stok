<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Voucher {{ $voucher->no_voucher }}</title>
    @vite('resources/css/voucher-cetak.css')
</head>

<body>
    <div class="bar">
        <button type="button" onclick="window.print()">Cetak</button>
        <button type="button" class="biasa" onclick="window.close()">Tutup</button>
    </div>

    @php
        $bahan = $voucher->bahanBaku;
    @endphp

    <div class="lembar">
        @if ($voucher->status === 'dibatalkan')
            <div class="batal">DIBATALKAN</div>
        @endif

        <h1 class="judul">VOUCHER PENGAMBILAN BAHAN BAKU</h1>

        <table class="kartu">
            <tr>
                <td class="k">No. Voucher</td>
                <td class="t">:</td>
                <td><strong>{{ $voucher->no_voucher }}</strong></td>
            </tr>

            <tr>
                <td class="k">Tgl. Ambil</td>
                <td class="t">:</td>
                <td>{{ $voucher->tanggal_ambil->format('d/m/Y') }}</td>
            </tr>

            <tr>
                <td class="k">Code barang</td>
                <td class="t">:</td>
                <td><strong>{{ $bahan->kode_barang }}</strong></td>
            </tr>

            <tr>
                <td class="k">Kwalitas</td>
                <td class="t">:</td>
                <td>{{ $bahan->kualitas->kode }}</td>
            </tr>

            <tr>
                <td class="k">
                    Ukuran <span class="kecil">(P × L)</span>
                </td>
                <td class="t">:</td>
                <td>
                    <strong>{{ $bahan->panjang }} × {{ $bahan->lebar }}</strong>
                </td>
            </tr>

            <tr>
                <td class="k">Qty</td>
                <td class="t">:</td>
                <td><strong>{{ $voucher->qty }}</strong></td>
            </tr>

            <tr>
                <td class="k">Item</td>
                <td class="t">:</td>
                <td>{{ $voucher->item ? implode(', ', $voucher->item) : '-' }}</td>
            </tr>

            <tr>
                <td class="k">Keterangan</td>
                <td class="t">:</td>
                <td>{{ $voucher->catatan ?: '-' }}</td>
            </tr>
        </table>

        <div class="bawah">
            <p class="kaki">
                Tanggal cetak: {{ now('Asia/Jakarta')->format('d/m/Y H:i') }}
            </p>

            <div class="ttd">
                Dibuat oleh,
                <div class="ruang"></div>
                <div class="nama">{{ $voucher->pencatat?->name ?? '-' }}</div>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('load', () => setTimeout(() => window.print(), 300));
    </script>
</body>
</html>
