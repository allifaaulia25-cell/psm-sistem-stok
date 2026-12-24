@extends('layouts.app')
@section('title', 'Stok Bahan')

@section('content')
    @include('partials.toast')

    <a href="{{ route('ppic.bahan-baku.index') }}" class="text-sm text-gray-500 hover:text-gray-900">← Kembali ke Bahan Baku</a>

    <div class="mb-4 mt-3 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <div>
            <h1 class="text-xl font-semibold text-gray-900">{{ $bahan->kode_barang }}</h1>
            <p class="mt-1 text-sm text-gray-500">
                {{ $bahan->supplier->nama }} · {{ $bahan->kualitas->kode }} · {{ $bahan->panjang }} × {{ $bahan->lebar }}
            </p>
        </div>
        <div class="text-right">
            <p class="text-sm text-gray-500">Stok Sekarang</p>
            <p class="text-3xl font-bold text-gray-900">{{ $bahan->stok }}</p>
        </div>
    </div>

    {{-- Catat Stok: barang datang dan barang rusak, sekali simpan --}}
    <div class="mb-4 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <h2 class="border-b border-gray-200 bg-gray-50 px-6 py-4 font-semibold text-gray-900">Catat Stok</h2>

        <form method="POST" action="{{ route('ppic.stok.masuk', $bahan) }}" class="space-y-5 p-6"
              onsubmit="this.querySelector('button[type=submit]').disabled = true">
            @csrf

            <div class="max-w-xs">
                <label for="tanggal" class="mb-1 block text-sm font-medium text-gray-900">Tanggal</label>
                <input id="tanggal" name="tanggal" type="date" required
                    value="{{ old('tanggal', now('Asia/Jakarta')->toDateString()) }}"
                    max="{{ now('Asia/Jakarta')->toDateString() }}"
                    class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">
                @error('tanggal')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                {{-- Barang datang --}}
                <div class="space-y-4 rounded-lg border border-gray-200 p-4">
                    <p class="text-sm font-semibold text-gray-900">Barang Datang</p>

                    <div>
                        <label for="qty_datang" class="mb-1 block text-sm font-medium text-gray-900">QTY Datang</label>
                        <input id="qty_datang" name="qty_datang" type="number" min="1" value="{{ old('qty_datang') }}"
                            class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">
                        @error('qty_datang')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="no_surat_jalan" class="mb-1 block text-sm font-medium text-gray-900">
                            No. Surat Jalan <span class="font-normal text-gray-400">(opsional)</span>
                        </label>
                        <input id="no_surat_jalan" name="no_surat_jalan" type="text" maxlength="100" value="{{ old('no_surat_jalan') }}"
                            placeholder="Contoh: 001/SJ/XII/2026"
                            class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">
                        @error('no_surat_jalan')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Barang rusak --}}
                <div class="space-y-4 rounded-lg border border-gray-200 p-4">
                    <p class="text-sm font-semibold text-gray-900">Barang Rusak</p>

                    <div>
                        <label for="qty_rusak" class="mb-1 block text-sm font-medium text-gray-900">QTY Rusak</label>
                        <input id="qty_rusak" name="qty_rusak" type="number" min="1" value="{{ old('qty_rusak') }}"
                            class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">
                        @error('qty_rusak')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="keterangan" class="mb-1 block text-sm font-medium text-gray-900">
                            Keterangan <span class="font-normal text-gray-400">(opsional)</span>
                        </label>
                        <input id="keterangan" name="keterangan" type="text" maxlength="255" value="{{ old('keterangan') }}"
                            placeholder="Contoh: basah kena hujan"
                            class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">
                        @error('keterangan')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <p class="text-xs text-gray-400">
                Isi salah satu atau keduanya.
            </p>

            <button type="submit" class="w-full rounded-lg bg-black px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">Simpan</button>
        </form>
    </div>

    {{-- Riwayat Stok --}}
    <div
        x-data="{
            bukaHapus: false,
            bukaEdit: false,
            urlHapus: '',
            jumlahHapus: '',
            jenisHapus: '',
            urlEdit: '',
            jenisEdit: '',
            tanggalEdit: '',
            qtyEdit: '',
            detailEdit: '',

            tanyaHapus(url, jumlah, jenis) {
                this.urlHapus = url;
                this.jumlahHapus = jumlah;
                this.jenisHapus = jenis;
                this.bukaHapus = true;
            },
            editData(url, jenis, tanggal, qty, detail) {
                this.urlEdit = url;
                this.jenisEdit = jenis;
                this.tanggalEdit = tanggal;
                this.qtyEdit = qty;
                this.detailEdit = detail || '';
                this.bukaEdit = true;
            },
            lanjutHapus() {
                this.bukaHapus = false;
                this.$refs.formHapus.action = this.urlHapus;
                this.$refs.formHapus.submit();
            },
        }"
        @keydown.escape.window="bukaHapus = false; bukaEdit = false"
        class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm"
    >
        <h2 class="border-b border-gray-200 bg-gray-50 px-6 py-4 font-semibold text-gray-900">Riwayat Stok</h2>

        <div class="overflow-x-auto">
            <table class="w-full whitespace-nowrap text-left text-sm">
                <thead class="border-b border-e-gray-200 text-gray-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">Tanggal</th>
                        <th class="px-4 py-3 font-medium">Jenis</th>
                        <th class="px-4 py-3 font-medium">Jumlah</th>
                        <th class="px-4 py-3 font-medium">Keterangan</th>
                        <th class="px-4 py-3 font-medium">Dicatat oleh</th>
                        <th class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($riwayat as $r)
                        <tr>
                            <td class="px-4 py-3 text-gray-600">{{ $r['tanggal']?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-4 py-3 text-gray-900">{{ $r['jenis'] }}</td>
                            <td class="px-4 py-3 font-semibold text-gray-900">{{ $r['jumlah'] }}</td>
                            <td class="px-4 py-3 text-gray-900">{{ $r['keterangan'] }}</td>
                            <td class="px-4 py-3 text-gray-900">{{ $r['pencatat'] }}</td>
                            <td class="px-4 py-3 text-right">
                                @if (! empty($r['masuk_id']))
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button"
                                            @click="editData({{ Js::from(route('ppic.barang-masuk.update', $r['masuk_id'])) }}, 'masuk', {{ Js::from($r['tanggal']?->format('Y-m-d')) }}, {{ Js::from($r['qty_raw']) }}, {{ Js::from($r['detail_edit']) }})"
                                            class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                            Edit
                                        </button>
                                        <button type="button"
                                            @click="tanyaHapus({{ Js::from(route('ppic.barang-masuk.destroy', $r['masuk_id'])) }}, {{ Js::from($r['qty_raw']) }}, 'barang masuk')"
                                            class="rounded-lg border border-red-100 px-3 py-1.5 text-sm font-medium text-red-600 hover:bg-red-50">
                                            Hapus
                                        </button>
                                    </div>
                                @elseif (! empty($r['rusak_id']))
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button"
                                            @click="editData({{ Js::from(route('ppic.rusak.update', $r['rusak_id'])) }}, 'rusak', {{ Js::from($r['tanggal']?->format('Y-m-d')) }}, {{ Js::from($r['qty_raw']) }}, {{ Js::from($r['detail_edit']) }})"
                                            class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                            Edit
                                        </button>
                                        <button type="button"
                                            @click="tanyaHapus({{ Js::from(route('ppic.rusak.destroy', $r['rusak_id'])) }}, {{ Js::from($r['qty_raw']) }}, 'barang rusak')"
                                            class="rounded-lg border border-red-100 px-3 py-1.5 text-sm font-medium text-red-600 hover:bg-red-50">
                                            Hapus
                                        </button>
                                    </div>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-gray-400">Belum ada riwayat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Form tersembunyi untuk hapus --}}
        <form x-ref="formHapus" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>

        {{-- Modal Edit --}}
        <div x-show="bukaEdit" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             x-transition.opacity>
            <div @click.outside="bukaEdit = false"
                 class="w-full max-w-lg rounded-2xl bg-white shadow-xl"
                 x-transition>
                <form method="POST" :action="urlEdit" class="space-y-4 p-6">
                    @csrf
                    @method('PUT')
                    <div>
                        <h3 class="text-xl font-semibold text-gray-900">Edit Riwayat Stok</h3>
                        <p class="mt-1 text-sm text-gray-500" x-text="jenisEdit === 'masuk' ? 'Ubah data barang masuk.' : 'Ubah data barang rusak.'"></p>
                    </div>

                    <div>
                        <label for="edit_tanggal" class="mb-1 block text-sm font-medium text-gray-900">Tanggal</label>
                        <input id="edit_tanggal" name="tanggal" type="date" required :max="'{{ now('Asia/Jakarta')->toDateString() }}'" x-model="tanggalEdit"
                            class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">
                    </div>

                    <div>
                        <label for="edit_qty" class="mb-1 block text-sm font-medium text-gray-900">Jumlah</label>
                        <input id="edit_qty" name="qty" type="number" min="1" max="1000000" required x-model="qtyEdit"
                            class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">
                    </div>

                    <div x-show="jenisEdit === 'masuk'" x-cloak>
                        <label for="edit_surat_jalan" class="mb-1 block text-sm font-medium text-gray-900">No. Surat Jalan (opsional)</label>
                        <input id="edit_surat_jalan" name="no_surat_jalan" type="text" maxlength="100" x-model="detailEdit"
                            class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">
                    </div>

                    <div x-show="jenisEdit === 'rusak'" x-cloak>
                        <label for="edit_keterangan" class="mb-1 block text-sm font-medium text-gray-900">Keterangan (opsional)</label>
                        <input id="edit_keterangan" name="keterangan" type="text" maxlength="255" x-model="detailEdit"
                            class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">
                    </div>

                    <div class="flex justify-end gap-2 border-t border-gray-200 pt-4">
                        <button type="button" @click="bukaEdit = false"
                            class="rounded-lg border border-gray-200 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Batal</button>
                        <button type="submit"
                            class="rounded-lg bg-black px-5 py-2.5 text-sm font-medium text-white hover:bg-gray-800">Simpan perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal konfirmasi hapus --}}
        <div x-show="bukaHapus" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             x-transition.opacity>
            <div @click.outside="bukaHapus = false"
                 class="w-full max-w-lg rounded-2xl bg-white shadow-xl"
                 x-transition>
                <div class="px-6 pb-5 pt-6">
                    <h3 class="text-xl font-semibold text-gray-900">Yakin ingin menghapus?</h3>
                    <p class="mt-3 text-gray-500">
                        Catatan <span class="font-semibold text-gray-900" x-text="jenisHapus"></span>
                        sebanyak <span class="font-semibold text-gray-900" x-text="jumlahHapus"></span>
                        akan dihapus. Perubahan stok akan dihitung otomatis.
                    </p>
                </div>
                <div class="flex justify-end gap-2 border-t border-gray-200 px-6 py-4">
                    <button type="button" @click="bukaHapus = false"
                        class="rounded-lg border border-gray-200 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Batal</button>
                    <button type="button" @click="lanjutHapus()"
                        class="rounded-lg bg-black px-5 py-2.5 text-sm font-medium text-white hover:bg-gray-800">Ya, hapus</button>
                </div>
            </div>
        </div>
    </div>
@endsection