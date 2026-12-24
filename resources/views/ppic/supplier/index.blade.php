@extends('layouts.app')
@section('title', 'Supplier')

@section('content')
    @include('partials.toast')

    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-xl font-semibold text-gray-900">Supplier</h1>
        <a href="{{ route('ppic.supplier.create') }}" class="rounded-lg bg-black px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">+ Tambah</a>
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full whitespace-nowrap text-left text-sm">
                <thead class="border-b border-gray-200 bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3 font-medium">Kode</th>
                        <th class="px-4 py-3 font-medium">Nama</th>
                        <th class="px-4 py-3 font-medium">Kontak</th>
                        <th class="px-4 py-3 font-medium">No. Telepon</th>
                        <th class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse ($suppliers as $supplier)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-gray-900">{{ $supplier->kode }}</td>
                            <td class="px-4 py-3 text-gray-900">{{ $supplier->nama }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $supplier->nama_kontak ?: '-' }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ $supplier->telepon ?: '-' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('ppic.supplier.edit', $supplier) }}" class="rounded-lg border border-gray-200 px-3 py-2 font-medium text-gray-900 hover:bg-gray-50">Edit</a>

                                    <button type="button" x-data
                                        @click="$dispatch('konfirmasi-hapus', {
                                            url: @js(route('ppic.supplier.destroy', $supplier)),
                                            jenis: 'supplier',
                                            nama: @js($supplier->kode . ' - ' . $supplier->nama)
                                        })"
                                        class="rounded-lg border border-gray-200 px-3 py-2 font-medium text-red-600 hover:bg-gray-50">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-gray-400">Belum ada supplier.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('partials.modal-hapus')
@endsection