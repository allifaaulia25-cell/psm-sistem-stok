@extends('layouts.app')
@section('title', 'Voucher')

@section('content')
    @include('partials.toast')

    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-xl font-semibold text-gray-900">Voucher</h1>

        <a href="{{ route('ppic.voucher.create') }}"
            class="rounded-lg bg-black px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
            + Tambah
        </a>
    </div>

    @if ($suppliers->isEmpty())
        <div class="rounded-xl border border-gray-200 bg-white p-6 text-center text-gray-400 shadow-sm">
            Belum ada supplier yang memiliki voucher.
        </div>
    @else
        <div
            x-data="{
                tab: 'semua',
                ada: ['semua', ...@js($suppliers->pluck('id')->map(fn ($id) => (string) $id)->values())],

                init() {
                    try {
                        const simpan = localStorage.getItem('tabVoucher');
                        if (this.ada.includes(simpan)) this.tab = simpan;
                    } catch (e) {}
                },

                pilih(id) {
                    this.tab = String(id);
                    try {
                        localStorage.setItem('tabVoucher', String(id));
                    } catch (e) {}
                },
            }"
        >
            {{-- TAB SEMUA DAN SUPPLIER --}}
            <div class="mb-3 flex flex-wrap gap-2">
                <button type="button" @click="pilih('semua')"
                    :class="tab === 'semua'
                        ? 'bg-black text-white'
                        : 'border border-gray-200 bg-white text-gray-900 hover:bg-gray-50'"
                    class="rounded-lg px-4 py-2 text-sm font-medium">
                    Semua
                </button>

                @foreach ($suppliers as $supplier)
                    <button type="button" @click="pilih('{{ $supplier->id }}')"
                        :class="tab === '{{ $supplier->id }}'
                            ? 'bg-black text-white'
                            : 'border border-gray-200 bg-white text-gray-900 hover:bg-gray-50'"
                        class="rounded-lg px-4 py-2 text-sm font-medium">
                        {{ $supplier->nama }}
                    </button>
                @endforeach
            </div>

            {{-- TAB SEMUA --}}
            <div x-show="tab === 'semua'" x-cloak
                class="overflow-x-auto rounded-xl border border-gray-300 bg-white shadow-sm">

                <table class="w-full whitespace-nowrap border-collapse text-sm">
                    <thead class="bg-gray-100 text-center font-semibold text-gray-900">
                        <tr>
                            <th rowspan="2" class="border border-gray-300 px-3 py-2">NO</th>
                            <th rowspan="2" class="border border-gray-300 px-3 py-2">NO VOUCHER</th>
                            <th rowspan="2" class="border border-gray-300 px-3 py-2">TANGGAL AMBIL</th>
                            <th rowspan="2" class="border border-gray-300 px-3 py-2">SUPPLIER</th>
                            <th rowspan="2" class="border border-gray-300 px-3 py-2">CODE BARANG</th>
                            <th rowspan="2" class="border border-gray-300 px-3 py-2">KWALITAS</th>
                            <th colspan="2" class="border border-gray-300 px-3 py-2">UKURAN</th>
                            <th rowspan="2" class="border border-gray-300 px-3 py-2">QTY</th>
                            <th rowspan="2" class="border border-gray-300 px-3 py-2">ITEM</th>
                            <th rowspan="2" class="border border-gray-300 px-3 py-2">PENGAMBIL</th>
                            <th rowspan="2" class="border border-gray-300 px-3 py-2">KETERANGAN</th>
                            <th rowspan="2" class="border border-gray-300 px-3 py-2">STATUS</th>
                            <th rowspan="2" class="border border-gray-300 px-3 py-2">AKSI</th>
                        </tr>
                        <tr>
                            <th class="border border-gray-300 px-3 py-2">P</th>
                            <th class="border border-gray-300 px-3 py-2">L</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($daftarVoucher as $v)
                            <tr class="hover:bg-gray-50 {{ $v->status === 'dibatalkan' ? 'bg-gray-50 text-gray-400' : '' }}">
                                <td class="border border-gray-300 px-3 py-2 text-center">
                                    {{ $loop->iteration }}
                                </td>

                                <td class="border border-gray-300 px-3 py-2 font-semibold {{ $v->status === 'dibatalkan' ? 'line-through' : 'text-gray-900' }}">
                                    {{ $v->no_voucher }}
                                </td>

                                <td class="border border-gray-300 px-3 py-2 text-center">
                                    {{ $v->tanggal_ambil->format('d/m/Y') }}
                                </td>

                                <td class="border border-gray-300 px-3 py-2">
                                    {{ $v->bahanBaku->supplier->nama }}
                                </td>

                                <td class="border border-gray-300 px-3 py-2 font-semibold">
                                    {{ $v->bahanBaku->kode_barang }}
                                </td>

                                <td class="border border-gray-300 px-3 py-2">
                                    {{ $v->bahanBaku->kualitas->kode }}
                                </td>

                                <td class="border border-gray-300 px-3 py-2 text-center">
                                    {{ $v->bahanBaku->panjang }}
                                </td>

                                <td class="border border-gray-300 px-3 py-2 text-center">
                                    {{ $v->bahanBaku->lebar }}
                                </td>

                                <td class="border border-gray-300 px-3 py-2 text-center font-semibold">
                                    {{ $v->qty }}
                                </td>

                                <td class="border border-gray-300 px-3 py-2">
                                    {{ $v->item ? implode(', ', $v->item) : '-' }}
                                </td>

                                <td class="border border-gray-300 px-3 py-2">
                                    {{ $v->nama_pengambil }}
                                </td>

                                <td class="border border-gray-300 px-3 py-2">
                                    {{ $v->catatan ?: '-' }}
                                </td>

                                <td class="border border-gray-300 px-3 py-2 text-center">
                                    @if ($v->status === 'dibatalkan')
                                        <span class="font-medium text-red-600">Dibatalkan</span>
                                        <p class="text-xs">{{ $v->alasan_batal }}</p>
                                    @else
                                        <span class="font-medium text-green-700">Selesai</span>
                                    @endif
                                </td>

                                {{-- AKSI TABEL SEMUA --}}
                                <td class="border border-gray-300 px-3 py-2">
                                    <div class="flex items-center justify-center">
                                        <a href="{{ route('ppic.voucher.cetak', $v) }}"
                                            target="_blank"
                                            rel="noopener"
                                            class="rounded-lg bg-black px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                                            Cetak
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14" class="border border-gray-300 px-3 py-6 text-center text-gray-400">
                                    Belum ada voucher.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- TAB PER SUPPLIER --}}
            @foreach ($suppliers as $supplier)
                @php
                    $voucherSupplier = $daftarVoucher->filter(
                        fn ($v) => (string) $v->bahanBaku->supplier_id === (string) $supplier->id
                    );
                @endphp

                <div x-show="tab === '{{ $supplier->id }}'" x-cloak
                    class="overflow-x-auto rounded-xl border border-gray-300 bg-white shadow-sm">

                    <table class="w-full whitespace-nowrap border-collapse text-sm">
                        <thead class="bg-gray-100 text-center font-semibold text-gray-900">
                            <tr>
                                <th rowspan="2" class="border border-gray-300 px-3 py-2">NO</th>
                                <th rowspan="2" class="border border-gray-300 px-3 py-2">NO VOUCHER</th>
                                <th rowspan="2" class="border border-gray-300 px-3 py-2">TANGGAL AMBIL</th>
                                <th rowspan="2" class="border border-gray-300 px-3 py-2">CODE BARANG</th>
                                <th rowspan="2" class="border border-gray-300 px-3 py-2">KWALITAS</th>
                                <th colspan="2" class="border border-gray-300 px-3 py-2">UKURAN</th>
                                <th rowspan="2" class="border border-gray-300 px-3 py-2">QTY</th>
                                <th rowspan="2" class="border border-gray-300 px-3 py-2">ITEM</th>
                                <th rowspan="2" class="border border-gray-300 px-3 py-2">PENGAMBIL</th>
                                <th rowspan="2" class="border border-gray-300 px-3 py-2">KETERANGAN</th>
                                <th rowspan="2" class="border border-gray-300 px-3 py-2">STATUS</th>
                                <th rowspan="2" class="border border-gray-300 px-3 py-2">AKSI</th>
                            </tr>
                            <tr>
                                <th class="border border-gray-300 px-3 py-2">P</th>
                                <th class="border border-gray-300 px-3 py-2">L</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($voucherSupplier as $v)
                                <tr class="hover:bg-gray-50 {{ $v->status === 'dibatalkan' ? 'bg-gray-50 text-gray-400' : '' }}">
                                    <td class="border border-gray-300 px-3 py-2 text-center">
                                        {{ $loop->iteration }}
                                    </td>

                                    <td class="border border-gray-300 px-3 py-2 font-semibold {{ $v->status === 'dibatalkan' ? 'line-through' : 'text-gray-900' }}">
                                        {{ $v->no_voucher }}
                                    </td>

                                    <td class="border border-gray-300 px-3 py-2 text-center">
                                        {{ $v->tanggal_ambil->format('d/m/Y') }}
                                    </td>

                                    <td class="border border-gray-300 px-3 py-2 font-semibold">
                                        {{ $v->bahanBaku->kode_barang }}
                                    </td>

                                    <td class="border border-gray-300 px-3 py-2">
                                        {{ $v->bahanBaku->kualitas->kode }}
                                    </td>

                                    <td class="border border-gray-300 px-3 py-2 text-center">
                                        {{ $v->bahanBaku->panjang }}
                                    </td>

                                    <td class="border border-gray-300 px-3 py-2 text-center">
                                        {{ $v->bahanBaku->lebar }}
                                    </td>

                                    <td class="border border-gray-300 px-3 py-2 text-center font-semibold">
                                        {{ $v->qty }}
                                    </td>

                                    <td class="border border-gray-300 px-3 py-2">
                                        {{ $v->item ? implode(', ', $v->item) : '-' }}
                                    </td>

                                    <td class="border border-gray-300 px-3 py-2">
                                        {{ $v->nama_pengambil }}
                                    </td>

                                    <td class="border border-gray-300 px-3 py-2">
                                        {{ $v->catatan ?: '-' }}
                                    </td>

                                    <td class="border border-gray-300 px-3 py-2 text-center">
                                        @if ($v->status === 'dibatalkan')
                                            <span class="font-medium text-red-600">Dibatalkan</span>
                                            <p class="text-xs">{{ $v->alasan_batal }}</p>
                                        @else
                                            <span class="font-medium text-green-700">Selesai</span>
                                        @endif
                                    </td>

                                    {{-- AKSI TABEL SUPPLIER --}}
                                    <td class="border border-gray-300 px-3 py-2">
                                        <div class="flex items-center justify-center">
                                            <a href="{{ route('ppic.voucher.cetak', $v) }}"
                                                target="_blank"
                                                rel="noopener"
                                                class="rounded-lg bg-black px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                                                Cetak
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="13" class="border border-gray-300 px-3 py-6 text-center text-gray-400">
                                        Belum ada voucher untuk {{ $supplier->nama }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
    @endif

    {{-- POP UP CETAK: muncul sekali setelah voucher baru disimpan --}}
    @if (session('cetak_url'))
        <div x-data="{ tampil: true }"
            @keydown.escape.window="tampil = false"
            x-show="tampil" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">

            <div @click.outside="tampil = false" role="dialog" aria-modal="true"
                class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-lg">

                <div class="p-6">
                    <h2 class="text-lg font-semibold text-gray-900">
                        Voucher berhasil disimpan
                    </h2>

                    <p class="mt-2 text-sm text-gray-500">
                        Cetak voucher <strong class="text-gray-900">{{ session('cetak_no') }}</strong>
                        sekarang? Ukuran kertas setengah F4 (tegak).
                    </p>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-gray-200 px-6 py-4">
                    <button type="button" @click="tampil = false"
                        class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">
                        Nanti
                    </button>

                    <a href="{{ session('cetak_url') }}" target="_blank" rel="noopener"
                        @click="tampil = false"
                        class="rounded-lg bg-black px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                        Cetak
                    </a>
                </div>
            </div>
        </div>
    @endif
@endsection