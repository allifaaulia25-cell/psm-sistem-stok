@extends('layouts.app')
@section('title', 'Tambah Voucher')

@section('content')
    @php
        // Kalau validasi gagal, daftar item sebelumnya dikembalikan. Minimal satu kartu item.
        $itemAwal = array_values((array) old('item', ['']));
        if (! $itemAwal) {
            $itemAwal = [''];
        }
    @endphp

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 bg-gray-50 px-6 py-4">
            <h1 class="text-lg font-semibold text-gray-900">Tambah Voucher</h1>
        </div>

        <form method="POST" action="{{ route('ppic.voucher.store') }}"
            class="space-y-5 p-6"
            onsubmit="this.querySelector('button[type=submit]').disabled = true"
            x-data="{
                bahan: @js($bahanList),
                supplier: '',
                kualitas: '',
                bahanId: '{{ old('bahan_baku_id') }}',
                items: [],
                uid: 0,

                init() {
                    const b = this.bahan.find(x => x.id === this.bahanId);
                    if (b) {
                        this.supplier = b.supplier_id;
                        this.kualitas = b.kualitas_id;
                    }

                    this.items = @js($itemAwal).map(t => ({ uid: ++this.uid, teks: t }));
                },

                tambahItem() {
                    this.items.push({ uid: ++this.uid, teks: '' });
                },

                hapusItem(i) {
                    if (this.items.length > 1) {
                        this.items.splice(i, 1);
                    }
                },

                get daftarSupplier() {
                    const unik = {};
                    this.bahan.forEach(b => unik[b.supplier_id] = b.supplier);
                    return Object.entries(unik).map(([id, nama]) => ({ id, nama }));
                },

                get daftarKualitas() {
                    const unik = {};
                    this.bahan
                        .filter(b => b.supplier_id === this.supplier)
                        .forEach(b => unik[b.kualitas_id] = b.kualitas);

                    return Object.entries(unik).map(([id, kode]) => ({ id, kode }));
                },

                get daftarUkuran() {
                    return this.bahan.filter(b =>
                        b.supplier_id === this.supplier &&
                        b.kualitas_id === this.kualitas
                    );
                },

                get terpilih() {
                    return this.bahan.find(b => b.id === this.bahanId);
                }
            }">

            @csrf

            {{-- Supplier, Kualitas, Ukuran --}}
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label for="supplier" class="mb-1 block text-sm font-medium text-gray-900">
                        Supplier
                    </label>

                    <div class="relative">
                        <select id="supplier" x-model="supplier"
                            @change="kualitas = ''; bahanId = ''"
                            class="w-full appearance-none rounded-lg border border-gray-200 py-2 pl-3 pr-10 text-sm">
                            <option value="">Pilih supplier</option>

                            <template x-for="s in daftarSupplier" :key="s.id">
                                <option :value="s.id" x-text="s.nama"></option>
                            </template>
                        </select>

                        <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500"
                            viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M5 8l5 5 5-5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                </div>

                <div>
                    <label for="kualitas" class="mb-1 block text-sm font-medium text-gray-900">
                        Kualitas
                    </label>

                    <div class="relative">
                        <select id="kualitas" x-model="kualitas"
                            @change="bahanId = ''"
                            :disabled="!supplier"
                            class="w-full appearance-none rounded-lg border border-gray-200 py-2 pl-3 pr-10 text-sm disabled:bg-gray-50">
                            <option value="">Pilih kualitas</option>

                            <template x-for="k in daftarKualitas" :key="k.id">
                                <option :value="k.id" x-text="k.kode"></option>
                            </template>
                        </select>

                        <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500"
                            viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M5 8l5 5 5-5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                </div>

                <div>
                    <label for="bahan_baku_id" class="mb-1 block text-sm font-medium text-gray-900">
                        Ukuran
                    </label>

                    <div class="relative">
                        <select id="bahan_baku_id" name="bahan_baku_id"
                            x-model="bahanId" :disabled="!kualitas" required
                            class="w-full appearance-none rounded-lg border border-gray-200 py-2 pl-3 pr-10 text-sm disabled:bg-gray-50">
                            <option value="">Pilih ukuran</option>

                            <template x-for="u in daftarUkuran" :key="u.id">
                                <option :value="u.id"
                                    x-text="u.ukuran + ' (stok ' + u.stok + ')'">
                                </option>
                            </template>
                        </select>

                        <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500"
                            viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M5 8l5 5 5-5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>

                    @error('bahan_baku_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <p x-show="terpilih" x-cloak class="text-sm text-gray-500">
                Stok tersedia:
                <strong class="text-gray-900" x-text="terpilih ? terpilih.stok : ''"></strong>
            </p>

            {{-- Nomor Voucher dan Qty --}}
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="no_voucher" class="mb-1 block text-sm font-medium text-gray-900">
                        No. voucher
                    </label>

                    <input id="no_voucher" name="no_voucher" type="text"
                        maxlength="50" required
                        value="{{ old('no_voucher', $usulanNomor) }}"
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">

                    <p class="mt-1 text-xs text-gray-400"></p>

                    @error('no_voucher')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="qty" class="mb-1 block text-sm font-medium text-gray-900">
                        Qty
                    </label>

                    <input id="qty" name="qty" type="number" min="1"
                        required value="{{ old('qty') }}"
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">

                    @error('qty')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Item (bisa lebih dari satu) --}}
                <div class="space-y-3 md:col-span-2">
                    <label class="block text-sm font-medium text-gray-900">
                        Item
                    </label>

                    <button type="button" @click="tambahItem()"
                        class="w-full rounded-lg border border-gray-200 bg-gray-50 px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-100">
                        + Tambah Item
                    </button>

                    <template x-for="(it, i) in items" :key="it.uid">
                        <div class="rounded-xl border border-gray-200 bg-white p-4">
                            <div class="mb-2 flex items-center justify-between">
                                <span class="text-sm font-semibold text-gray-900" x-text="'Item #' + (i + 1)"></span>

                                <button type="button" x-show="items.length > 1" x-cloak @click="hapusItem(i)"
                                    class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700">
                                    Hapus
                                </button>
                            </div>

                            <input type="text" name="item[]" x-model="it.teks"
                                maxlength="255" :required="i === 0"
                                class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">
                        </div>
                    </template>

                    @if ($errors->has('item') || $errors->has('item.*'))
                        <p class="text-sm text-red-600">{{ $errors->first('item') ?: $errors->first('item.*') }}</p>
                    @endif
                </div>

                {{-- Tanggal Ambil --}}
                <div>
                    <label for="tanggal_ambil" class="mb-1 block text-sm font-medium text-gray-900">
                        Tanggal ambil
                    </label>

                    <input id="tanggal_ambil" name="tanggal_ambil" type="date"
                        required
                        value="{{ old('tanggal_ambil', now('Asia/Jakarta')->toDateString()) }}"
                        max="{{ now('Asia/Jakarta')->toDateString() }}"
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">

                    @error('tanggal_ambil')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Nama Pengambil --}}
                <div>
                    <label for="nama_pengambil" class="mb-1 block text-sm font-medium text-gray-900">
                        Nama pengambil
                    </label>

                    <input id="nama_pengambil" name="nama_pengambil"
                        type="text" maxlength="255" required
                        value="{{ old('nama_pengambil') }}"
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">

                    @error('nama_pengambil')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Catatan --}}
                <div class="md:col-span-2">
                    <label for="catatan" class="mb-1 block text-sm font-medium text-gray-900">
                        Keterangan
                    </label>

                    <input id="catatan" name="catatan" type="text"
                        maxlength="1000" value="{{ old('catatan') }}"
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">

                    @error('catatan')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Tombol --}}
            <div class="flex justify-end gap-2">
                <a href="{{ route('ppic.voucher.index') }}"
                    class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-900">
                    Batal
                </a>

                <button type="submit"
                    class="rounded-lg bg-black px-4 py-2 text-sm font-medium text-white">
                    Simpan
                </button>
            </div>
        </form>
    </div>
@endsection