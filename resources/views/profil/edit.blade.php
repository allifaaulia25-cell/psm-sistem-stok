@extends('layouts.app')
@section('title', 'Profil')

@section('content')
    @include('partials.toast')

    @php
        $roleLabels = [
            'ppic_bahanbaku' => 'PPIC Bahan Baku',
            'admin' => 'Admin',
            'owner' => 'Owner',
        ];
        $kotak = 'w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-black focus:outline-none focus:ring-1 focus:ring-black';
        $terkunci = 'w-full rounded-lg border border-gray-200 bg-gray-100 px-3 py-2 text-sm text-gray-500';
    @endphp

    <div x-data="{ konfirmasi: false, lihat: false, password: '' }"
         @keydown.escape.window="konfirmasi = false"
         class="mx-auto max-w-2xl">

        <h1 class="mb-4 text-xl font-semibold text-gray-900">Profil</h1>

        <form x-ref="form" method="POST" action="{{ route('profil.update') }}"
              class="space-y-4 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')

            {{-- Identitas --}}
            <div class="flex items-center gap-4">
                <div class="flex h-14 w-14 items-center justify-center rounded-full bg-blue-100 text-xl font-semibold text-blue-600">
                    {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                </div>
                <div>
                    <p class="text-lg font-semibold text-gray-900">{{ $user->name }}</p>
                    <p class="text-sm text-gray-500">{{ $roleLabels[$user->role] ?? 'Belum ada role' }}</p>
                </div>
            </div>

            <div>
                <label for="name" class="mb-1 block text-sm font-medium text-gray-900">Nama</label>
                <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="100" class="{{ $kotak }}">
                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-900">Email</label>
                <input type="text" value="{{ $user->email }}" disabled class="{{ $terkunci }}">
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-900">Peran</label>
                <input type="text" value="{{ $roleLabels[$user->role] ?? 'Belum ada role' }}" disabled class="{{ $terkunci }}">
            </div>

            <p class="text-xs text-gray-400">Email tidak bisa diubah. Peran hanya bisa diubah oleh owner.</p>

            <div>
                <label for="password" class="mb-1 block text-sm font-medium text-gray-900">Password baru</label>
                <div class="relative">
                    <input :type="lihat ? 'text' : 'password'" id="password" name="password" x-model="password"
                           placeholder="Kosongkan kalau tidak ingin mengubah" minlength="8" autocomplete="new-password"
                           class="{{ $kotak }} pr-28">
                    <button type="button" @click="lihat = !lihat"
                            class="absolute inset-y-0 right-0 px-3 text-sm text-gray-500 hover:text-gray-700"
                            x-text="lihat ? 'Sembunyikan' : 'Lihat'"></button>
                </div>
                @error('password')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-gray-400">
                    Minimal 8 karakter. Isi kalau ingin login lewat email dan password (misalnya kalau kamu daftar lewat Google).
                </p>
            </div>

            <button type="button" @click="$refs.form.reportValidity() && (konfirmasi = true)"
                    class="rounded-lg bg-black px-5 py-2.5 text-sm font-medium text-white hover:bg-gray-800">
                Simpan
            </button>

            {{-- Pop up konfirmasi --}}
            <div x-show="konfirmasi" x-cloak x-transition.opacity
                 class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
                <div @click.outside="konfirmasi = false"
                     class="w-full max-w-lg rounded-2xl bg-white shadow-xl" x-transition>
                    <div class="px-6 pb-5 pt-6">
                        <h3 class="text-xl font-semibold text-gray-900">Simpan perubahan?</h3>
                        <p class="mt-3 text-gray-500">Perubahan pada profilmu akan disimpan.</p>
                        <p class="mt-2 text-gray-500" x-show="password.length > 0">
                            Password kamu juga akan <span class="font-semibold text-gray-900">diganti</span>.
                        </p>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-gray-200 px-6 py-4">
                        <button type="button" @click="konfirmasi = false"
                                class="rounded-lg border border-gray-200 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            Batal
                        </button>
                        <button type="submit"
                                class="rounded-lg bg-black px-5 py-2.5 text-sm font-medium text-white hover:bg-gray-800">
                            Ya, simpan
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection