@extends('layouts.app')
@section('title', 'Kualitas')

@section('content')
    @include('partials.toast')

    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-xl font-semibold text-gray-900">Kualitas</h1>
        <a href="{{ route('ppic.kualitas.create') }}" class="rounded-lg bg-black px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">+ Tambah</a>
    </div>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 font-medium">Kode</th>
                    <th class="px-4 py-3 text-right font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($daftarKualitas as $item)
                    <tr>
                        <td class="break-all px-4 py-3 font-semibold text-gray-900">{{ $item->kode }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('ppic.kualitas.edit', $item) }}" class="rounded-lg border border-gray-200 px-3 py-2 font-medium text-gray-900 hover:bg-gray-50">Edit</a>

                                <button type="button" x-data
                                    @click="$dispatch('konfirmasi-hapus', {
                                        url: @js(route('ppic.kualitas.destroy', $item)),
                                        jenis: 'kualitas',
                                        nama: @js($item->kode)
                                    })"
                                    class="rounded-lg border border-red-200 px-3 py-2 font-medium text-red-600 hover:bg-red-50">
                                    Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2" class="px-4 py-6 text-center text-gray-400">Belum ada kualitas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.modal-hapus')
@endsection