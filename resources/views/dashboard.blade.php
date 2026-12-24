
@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
    <div data-realtime-manual x-data="{
            supplier: @js($data['supplier']),
            dari: '{{ $data['dari'] }}',
            sampai: '{{ $data['sampai'] }}',
            tab: '',
            diperbarui: '{{ now('Asia/Jakarta')->format('H:i:s') }}',
            memuat: false,
            terhubung: false,
            tunda: null,
            detailId: null,

            // Urutkan bahan baku berdasarkan ID terkecil ke terbesar
            urutkan(data) {
                return (data || []).map(s => ({
                    ...s,
                    baris: [...(s.baris || [])].sort((a, b) =>
                        Number(a.id) - Number(b.id)
                    )
                }));
            },

            init() {
                this.supplier = this.urutkan(this.supplier);

                this.tab = this.supplier[0] ? this.supplier[0].supplier : '';
                this.terhubung = !!(window.realtime && window.realtime.terhubung);

                window.addEventListener('realtime-status', (e) => {
                    this.terhubung = e.detail.terhubung;
                    if (this.terhubung) this.muat(true);
                });

                window.addEventListener('stok-berubah', () => this.muat(true));

                setInterval(() => this.muat(true), 5000);
            },

            get aktif() {
                return this.supplier.find(s => s.supplier === this.tab)
                    || this.supplier[0]
                    || null;
            },

            // Bahan yang sedang dibuka di pop up Detail
            get detail() {
                if (this.detailId === null) return null;

                for (const s of this.supplier) {
                    const b = s.baris.find(x => x.id === this.detailId);
                    if (b) return b;
                }

                return null;
            },

            // Total bersih barang masuk dan pengambilan WIP
            get totalDetail() {
                return this.detail
                    ? this.detail.riwayat.reduce((jumlah, r) => jumlah + Number(r.qty), 0)
                    : 0;
            },

            tgl(t) {
                return t.split('-').reverse().join('/');
            },

            // Menampilkan tanda + untuk barang masuk dan - untuk barang keluar
            formatQty(qty) {
                const jumlah = Number(qty);

                if (jumlah > 0) return '+' + jumlah;
                if (jumlah < 0) return String(jumlah);

                return '0';
            },

            async muat(diam = false) {
                if (diam && (!this.dari || !this.sampai)) return;

                if (!diam) this.memuat = true;

                try {
                    const p = new URLSearchParams({
                        dari: this.dari,
                        sampai: this.sampai
                    });

                    const r = await fetch(
                        '{{ route('dashboard.data') }}?' + p,
                        {
                            headers: {
                                'Accept': 'application/json'
                            }
                        }
                    );

                    if (r.ok) {
                        const h = await r.json();

                        // Data terbaru tetap diurutkan setelah refresh
                        this.supplier = this.urutkan(h.supplier);

                        if (!diam) {
                            this.dari = h.dari;
                            this.sampai = h.sampai;
                        }

                        if (!this.supplier.some(s => s.supplier === this.tab)) {
                            this.tab = this.supplier[0]
                                ? this.supplier[0].supplier
                                : '';
                        }

                        this.diperbarui = new Date().toLocaleTimeString(
                            'en-GB',
                            { timeZone: 'Asia/Jakarta' }
                        );
                    }
                } catch (e) {
                    console.error('Gagal memuat stok:', e);
                }

                this.memuat = false;
            }
        }">

        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-gray-900">
                    Stok Gudang Bahan Baku
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    Periode
                    <strong class="text-gray-900"
                        x-text="tgl(dari) + ' - ' + tgl(sampai)">
                    </strong>
                    · Diperbarui
                    <strong class="text-gray-900" x-text="diperbarui"></strong>
                </p>

                <p class="mt-1 flex items-center gap-2 text-xs text-gray-500">
                    <span
                        class="inline-block h-2 w-2 rounded-full"
                        :class="terhubung ? 'bg-green-500' : 'bg-gray-300'">
                    </span>

                    <span x-text="terhubung
                        ? 'Real time aktif'
                        : 'Real time tidak terhubung'">
                    </span>
                </p>
            </div>

            <form @submit.prevent="muat()" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="dari"
                        class="mb-1 block text-xs font-medium text-gray-500">
                        Dari
                    </label>

                    <input id="dari" type="date" x-model="dari" required
                        class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="sampai"
                        class="mb-1 block text-xs font-medium text-gray-500">
                        Sampai
                    </label>

                    <input id="sampai" type="date" x-model="sampai" required
                        class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm">
                </div>

                <button type="submit" :disabled="memuat"
                    class="rounded-lg bg-black px-4 py-2 text-sm font-medium text-white hover:bg-gray-800 disabled:opacity-50">
                    <span x-text="memuat ? 'Memuat...' : 'Tampilkan'"></span>
                </button>
            </form>
        </div>

        <p x-show="supplier.length === 0" x-cloak
            class="rounded-xl border border-gray-200 bg-white p-6 text-center text-gray-400">
            Belum ada data stok.
        </p>

        {{-- Tab Supplier --}}
        <div class="mb-3 flex flex-wrap gap-2">
            <template x-for="s in supplier" :key="s.supplier">
                <button type="button" @click="tab = s.supplier"
                    :class="tab === s.supplier
                        ? 'bg-black text-white'
                        : 'border border-gray-200 bg-white text-gray-900 hover:bg-gray-50'"
                    class="rounded-lg px-4 py-2 text-sm font-medium"
                    x-text="s.supplier">
                </button>
            </template>
        </div>

        {{-- Tabel Stok --}}
        <div x-show="aktif" x-cloak
            class="overflow-x-auto rounded-xl border border-gray-300 bg-white shadow-sm">

            <table class="w-full whitespace-nowrap border-collapse text-sm">
                <thead class="bg-gray-100 text-center font-semibold text-gray-900">
                    <tr>
                        <th rowspan="2" class="border border-gray-300 px-3 py-2">NO</th>
                        <th rowspan="2" class="border border-gray-300 px-3 py-2 text-left">CODE BARANG</th>
                        <th rowspan="2" class="border border-gray-300 px-3 py-2 text-left">KWALITAS</th>
                        <th colspan="2" class="border border-gray-300 px-3 py-2">UKURAN</th>
                        <th colspan="3" class="border border-gray-300 px-3 py-2">BARANG DATANG</th>
                        <th rowspan="2" class="border border-gray-300 px-3 py-2">STOK AWAL</th>
                        <th rowspan="2" class="border border-gray-300 px-3 py-2">STOK FISIK</th>
                        <th rowspan="2" class="border border-gray-300 px-3 py-2">PENGAMBILAN WIP</th>
                        <th rowspan="2" class="border border-gray-300 px-3 py-2">STOK AKHIR</th>
                    </tr>

                    <tr>
                        <th class="border border-gray-300 px-3 py-2">P</th>
                        <th class="border border-gray-300 px-3 py-2">L</th>
                        <th class="border border-gray-300 px-3 py-2">TANGGAL</th>
                        <th class="border border-gray-300 px-3 py-2">QTY</th>
                        <th class="border border-gray-300 px-3 py-2">DETAIL</th>
                    </tr>
                </thead>

                <tbody>
                    <template x-for="(b, i) in (aktif ? aktif.baris : [])" :key="b.id">
                        <tr class="hover:bg-gray-50">
                            <td class="border border-gray-300 px-3 py-2 text-center"
                                x-text="i + 1">
                            </td>

                            <td class="border border-gray-300 px-3 py-2"
                                x-text="b.kode_barang">
                            </td>

                            <td class="border border-gray-300 px-3 py-2"
                                x-text="b.kualitas">
                            </td>

                            <td class="border border-gray-300 px-3 py-2 text-center"
                                x-text="b.p">
                            </td>

                            <td class="border border-gray-300 px-3 py-2 text-center"
                                x-text="b.l">
                            </td>

                            <td class="border border-gray-300 px-3 py-2 text-center"
                                x-text="b.tgl_datang ?? ''">
                            </td>

                            <td class="border border-gray-300 px-3 py-2 text-center"
                                x-text="b.qty_datang > 0 ? b.qty_datang : ''">
                            </td>

                            <td class="border border-gray-300 px-3 py-2 text-center">
                                <button type="button"
                                    x-show="b.tgl_datang"
                                    @click="detailId = b.id"
                                    class="rounded-lg bg-black px-3 py-1 text-xs font-medium text-white hover:bg-gray-800">
                                    Detail
                                </button>
                            </td>

                            <td class="border border-gray-300 px-3 py-2 text-center"
                                x-text="b.awal">
                            </td>

                            <td class="border border-gray-300 px-3 py-2 text-center"
                                x-text="b.fisik ?? ''">
                            </td>

                            <td class="border border-gray-300 px-3 py-2 text-center"
                                x-text="b.wip > 0 ? b.wip : ''">
                            </td>

                            <td class="border border-gray-300 px-3 py-2 text-center font-semibold"
                                :class="b.akhir <= 0 ? 'text-red-600' : 'text-gray-900'"
                                x-text="b.akhir">
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Pop up Detail Pergerakan Stok --}}
        <div x-show="detail" x-cloak
            @keydown.escape.window="detailId = null"
            @click.self="detailId = null"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">

            <template x-if="detail">
                <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                    <h2 class="text-lg font-semibold text-gray-900">
                        Detail Pergerakan Stok
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        <span class="font-medium text-gray-900" x-text="detail.kode_barang"></span>
                        · <span x-text="detail.kualitas"></span>
                        · <span x-text="detail.p + ' x ' + detail.l"></span>
                    </p>

                    <div class="mt-4 max-h-72 overflow-y-auto rounded-xl border border-gray-200">
                        <table class="w-full border-collapse text-sm">
                            <thead class="bg-gray-100 text-center font-semibold text-gray-900">
                                <tr>
                                    <th class="border-b border-gray-200 px-3 py-2">TANGGAL</th>
                                    <th class="border-b border-gray-200 px-3 py-2">QTY</th>
                                    <th class="border-b border-gray-200 px-3 py-2 text-left">KETERANGAN</th>
                                </tr>
                            </thead>

                            <tbody>
                                <template x-for="(r, n) in detail.riwayat" :key="n">
                                    <tr>
                                        <td class="border-b border-gray-100 px-3 py-2 text-center"
                                            x-text="tgl(r.tanggal)">
                                        </td>

                                        <td class="border-b border-gray-100 px-3 py-2 text-center font-semibold"
                                            :class="Number(r.qty) > 0 ? 'text-green-700' : 'text-red-600'"
                                            x-text="formatQty(r.qty)">
                                        </td>

                                        <td class="border-b border-gray-100 px-3 py-2 text-xs text-gray-500">
                                            <span x-text="r.sumber"></span>
                                        </td>
                                    </tr>
                                </template>

                                <tr x-show="detail.riwayat.length === 0">
                                    <td colspan="3"
                                        class="px-3 py-4 text-center text-gray-400">
                                        Belum ada riwayat pergerakan stok.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <p class="mt-3 text-sm text-gray-500">
                        Total pergerakan bersih:
                        <strong class="text-gray-900" x-text="formatQty(totalDetail)"></strong>
                    </p>

                    <div class="mt-5 flex justify-end">
                        <button type="button" @click="detailId = null"
                            class="rounded-lg bg-black px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                            Tutup
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>
@endsection
