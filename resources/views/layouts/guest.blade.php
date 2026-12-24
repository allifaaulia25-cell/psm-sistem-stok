<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>@yield('title') - Stok</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-xl shadow p-8">
        <h1 class="text-2xl font-bold text-center text-gray-800 mb-6">Sistem Stok</h1>

        @yield('content')
    </div>

    {{-- POP UP: pendaftaran berhasil (menunggu owner) atau kegagalan masuk/daftar --}}
    @php
        $pesanGagal = $errors->all();
        $pesanDaftar = session('pendaftaran');
    @endphp

    @if ($pesanDaftar || count($pesanGagal))
        <div x-data="{ tampil: true }"
            @keydown.escape.window="tampil = false"
            x-show="tampil" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">

            <div @click.outside="tampil = false" role="dialog" aria-modal="true"
                class="w-full max-w-sm overflow-hidden rounded-2xl bg-white shadow-lg">

                <div class="p-6 text-center">
                    @if ($pesanDaftar)
                        <h2 class="text-lg font-semibold text-gray-900">Pendaftaran berhasil</h2>
                        <p class="mt-2 text-sm text-gray-500">{{ $pesanDaftar }}</p>
                    @else
                        <h2 class="text-lg font-semibold text-gray-900">
                            @yield('judul_gagal', 'Terjadi kesalahan')
                        </h2>
                        <div class="mt-2 space-y-1 text-sm text-gray-500">
                            @foreach ($pesanGagal as $pesan)
                                <p>{{ $pesan }}</p>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="border-t border-gray-200 px-6 py-4">
                    <button type="button" @click="tampil = false"
                        class="w-full rounded-lg bg-black px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                        {{ $pesanDaftar ? 'Mengerti' : 'Tutup' }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</body>
</html>