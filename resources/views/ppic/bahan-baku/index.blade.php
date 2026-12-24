@extends('layouts.app')
@section('title', 'Bahan Baku')

@section('content')
    @include('partials.toast')

    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-xl font-semibold text-gray-900">Bahan Baku</h1>
        <a href="{{ route('ppic.bahan-baku.create') }}" class="rounded-lg bg-black px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">+ Tambah</a>
    </div>

    @if ($suppliers->isEmpty())
        <div class="rounded-xl border border-gray-200 bg-white p-6 text-center text-gray-400 shadow-sm">
            Belum ada supplier. Tambahkan dulu di menu Supplier.
        </div>
    @else
        <div
            x-data="{
                tab: {{ $suppliers->first()->id }},
                ada: @js($suppliers->pluck('id')),

                init() {
                    try {
                        const simpan = parseInt(localStorage.getItem('tabBahanBaku'));
                        if (this.ada.includes(simpan)) this.tab = simpan;
                    } catch (e) {}
                },

                pilih(id) {
                    this.tab = id;
                    try { localStorage.setItem('tabBahanBaku', id); } catch (e) {}
                },
            }"
        >
            {{-- Tab per supplier --}}
            <div class="mb-3 flex flex-wrap gap-2">
                @foreach ($suppliers as $supplier)
                    <button type="button" @click="pilih({{ $supplier->id }})"
                        :class="tab === {{ $supplier->id }}
                            ? 'bg-black text-white'
                            : 'border border-gray-200 bg-white text-gray-900 hover:bg-gray-50'"
                        class="rounded-lg px-4 py-2 text-sm font-medium">
                        {{ $supplier->nama }}
                    </button>
                @endforeach
            </div>

            {{-- Tabel tiap supplier --}}
            @foreach ($suppliers as $supplier)
                @php $daftarBahan = $perSupplier[$supplier->id] ?? collect(); @endphp

                <div x-show="tab === {{ $supplier->id }}" x-cloak
                     class="overflow-x-auto rounded-xl border border-gray-300 bg-white shadow-sm">
                    <table class="w-full whitespace-nowrap border-collapse text-sm">
                        <thead class="bg-gray-100 text-center font-semibold text-gray-900">
                            <tr>
                                <th rowspan="2" class="border border-gray-300 px-3 py-2">NO</th>
                                <th rowspan="2" class="border border-gray-300 px-3 py-2 text-left">CODE BARANG</th>
                                <th rowspan="2" class="border border-gray-300 px-3 py-2 text-left">KWALITAS</th>
                                <th colspan="2" class="border border-gray-300 px-3 py-2">UKURAN</th>
                                <th rowspan="2" class="border border-gray-300 px-3 py-2">STOK</th>
                                <th rowspan="2" class="border border-gray-300 px-3 py-2">AKSI</th>
                            </tr>
                            <tr>
                                <th class="border border-gray-300 px-3 py-2">P</th>
                                <th class="border border-gray-300 px-3 py-2">L</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($daftarBahan as $bahan)
                                <tr class="hover:bg-gray-50">
                                    <td class="border border-gray-300 px-3 py-2 text-center">{{ $loop->iteration }}</td>
                                    <td class="border border-gray-300 px-3 py-2 font-semibold text-gray-900">{{ $bahan->kode_barang }}</td>
                                    <td class="border border-gray-300 px-3 py-2">{{ $bahan->kualitas->kode }}</td>
                                    <td class="border border-gray-300 px-3 py-2 text-center">{{ $bahan->panjang }}</td>
                                    <td class="border border-gray-300 px-3 py-2 text-center">{{ $bahan->lebar }}</td>
                                    <td class="border border-gray-300 px-3 py-2 text-center font-semibold {{ $bahan->stok <= 0 ? 'text-red-600' : 'text-gray-900' }}">{{ $bahan->stok }}</td>
                                    <td class="border border-gray-300 px-3 py-2">
                                        <div class="flex items-center justify-center gap-2">
                                            <a href="{{ route('ppic.stok.show', $bahan) }}" class="rounded-lg bg-black px-3 py-1.5 font-medium text-white hover:bg-gray-800">Stok</a>
                                            <a href="{{ route('ppic.bahan-baku.edit', $bahan) }}" class="rounded-lg border border-gray-200 px-3 py-1.5 font-medium text-gray-900 hover:bg-gray-50">Edit</a>

                                            <button type="button" x-data
                                                @click="$dispatch('konfirmasi-hapus', {
                                                    url: @js(route('ppic.bahan-baku.destroy', $bahan)),
                                                    jenis: 'bahan baku',
                                                    nama: @js($bahan->kode_barang . ' (' . $bahan->panjang . ' × ' . $bahan->lebar . ') beserta riwayat stoknya')
                                                })"
                                                class="rounded-lg border border-gray-200 px-3 py-1.5 font-medium text-red-600 hover:bg-gray-50">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="border border-gray-300 px-3 py-6 text-center text-gray-400">
                                        Belum ada bahan baku untuk {{ $supplier->nama }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
    @endif

    @include('partials.modal-hapus')
@endsection