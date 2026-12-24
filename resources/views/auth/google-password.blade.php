@extends('layouts.guest')
@section('title', 'Buat Password')
@section('judul_gagal', 'Gagal daftar')

@section('content')
    <form method="POST" action="{{ route('google.password.store') }}" class="space-y-3">
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-gray-900 mb-1">Nama</label>
            <input id="name" type="text" value="{{ $user->name }}" readonly
                class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-500 focus:outline-none">
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-gray-900 mb-1">Email</label>
            <input id="email" type="text" value="{{ $user->email }}" readonly
                class="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-500 focus:outline-none">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-gray-900 mb-1">Password</label>
            <div class="relative">
                <input id="password" name="password" type="password" required minlength="8" autofocus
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

    <script>
        document.getElementById('toggle-password').addEventListener('click', function () {
            var input = document.getElementById('password');
            var hidden = input.type === 'password';
            input.type = hidden ? 'text' : 'password';
            this.textContent = hidden ? 'Sembunyi' : 'Lihat';
        });
    </script>
@endsection