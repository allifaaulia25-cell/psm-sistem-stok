@extends('layouts.guest')
@section('title', 'Daftar')
@section('judul_gagal', 'Gagal daftar')

@section('content')
    <form method="POST" action="{{ route('register.store') }}" class="space-y-3">
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-gray-900 mb-1">Nama</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus
                class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:border-gray-400">
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-gray-900 mb-1">Email</label>
            <input id="email" name="email" type="text" value="{{ old('email') }}" required
                class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:outline-none focus:border-gray-400">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-gray-900 mb-1">Password</label>
            <div class="relative">
                <input id="password" name="password" type="password" required minlength="8"
                    class="w-full rounded-lg border border-gray-200 px-3 py-2 pr-16 text-sm focus:outline-none focus:border-gray-400">
                <button type="button" id="toggle-password"
                    class="absolute inset-y-0 right-3 text-sm text-gray-500 hover:text-gray-900">
                    Lihat
                </button>
            </div>
            <p class="text-xs text-gray-400 mt-1">Minimal 8 karakter.</p>
        </div>

        <button type="submit"
            class="w-full rounded-lg bg-black text-white py-2 text-sm font-medium hover:bg-gray-800">
            Daftar
        </button>
    </form>

    <p class="text-center text-xs text-gray-400 my-3">atau</p>

    <a href="{{ Route::has('google.redirect') ? route('google.redirect') : '#' }}"
        class="flex items-center justify-center w-full rounded-lg border border-gray-200 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">
        <svg class="w-4 h-4 mr-2" viewBox="0 0 24 24">
            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.27-4.74 3.27-8.1z"/>
            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18A11 11 0 0 0 1 12c0 1.78.43 3.45 1.18 4.93l3.66-2.84z"/>
            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84C6.71 7.31 9.14 5.38 12 5.38z"/>
        </svg>
        Daftar dengan Google
    </a>

    <p class="text-center text-sm text-gray-500 mt-4">
        Sudah punya akun? <a href="{{ route('login') }}" class="text-gray-900 font-medium hover:underline">Masuk</a>
    </p>

    <script>
        document.getElementById('toggle-password').addEventListener('click', function () {
            var input = document.getElementById('password');
            var hidden = input.type === 'password';
            input.type = hidden ? 'text' : 'password';
            this.textContent = hidden ? 'Sembunyi' : 'Lihat';
        });
    </script>
@endsection