@if (session('sukses') || session('gagal'))
    @php
        $berhasil = session()->has('sukses');
    @endphp

    <div x-data="{ tampil: true }" x-init="setTimeout(() => tampil = false, 4000)"
        x-show="tampil" x-transition role="status"
        class="fixed left-1/2 top-4 z-50 flex w-[calc(100%-2rem)] max-w-md -translate-x-1/2 items-center gap-3 rounded-2xl border bg-white px-4 py-4 shadow-lg {{ $berhasil ? 'border-green-200' : 'border-red-200' }}">

        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full font-bold text-white {{ $berhasil ? 'bg-green-500' : 'bg-red-500' }}">
            {{ $berhasil ? '✓' : '!' }}
        </span>

        <p class="flex-1 text-sm text-gray-800">{{ session('sukses') ?? session('gagal') }}</p>

        <button type="button" @click="tampil = false" aria-label="Tutup"
            class="text-xl leading-none text-gray-400 hover:text-gray-700">&times;</button>
    </div>
@endif