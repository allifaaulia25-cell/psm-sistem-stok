@extends('layouts.app')
@section('title', 'Kelola Akun')

@section('content')
    @php
        $roleLabels = [
            'ppic_bahanbaku' => 'PPIC Bahan Baku',
            'admin' => 'Admin',
            'owner' => 'Owner',
        ];

        $kelompok = [
            ['judul' => 'Menunggu Persetujuan', 'data' => $menunggu, 'tampil' => $menunggu->isNotEmpty(), 'menunggu' => true],
            ['judul' => 'Akun Aktif',           'data' => $aktif,    'tampil' => true,                     'menunggu' => false],
            ['judul' => 'Akun Nonaktif',        'data' => $nonaktif, 'tampil' => $nonaktif->isNotEmpty(),  'menunggu' => false],
        ];
    @endphp

    <div
        x-data="{
            buka: false,
            nonaktif: true,
            nama: '',
            form: null,

            // Dipanggil saat tombol Simpan ditekan
            tanya(e, aktifAwal, nama) {
                const f = e.target;
                const aktifBaru = f.elements['is_active'].value === '1';

                // Status tidak berubah (hanya role) -> langsung simpan
                if (aktifBaru === aktifAwal) {
                    f.submit();
                    return;
                }

                this.form = f;
                this.nama = nama;
                this.nonaktif = ! aktifBaru;
                this.buka = true;
            },

            lanjut() {
                this.buka = false;
                this.form.submit();
            },
        }"
        @keydown.escape.window="buka = false"
    >
        <div class="mb-4 flex items-center gap-3">
            <h1 class="text-xl font-semibold text-gray-900">Kelola Akun</h1>
            <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-sm font-medium text-green-700">
                {{ $users->count() }}
            </span>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        <div class="space-y-8">
            @foreach ($kelompok as $k)
                @if ($k['tampil'])
                    <div>
                        <h2 class="mb-2 text-sm font-semibold text-gray-700">
                            {{ $k['judul'] }}
                            <span class="font-normal text-gray-400">({{ $k['data']->count() }})</span>
                        </h2>

                        <div class="overflow-hidden rounded-xl border {{ $k['menunggu'] ? 'border-amber-300' : 'border-gray-200' }} bg-white shadow-sm">
                            <div class="overflow-x-auto">
                                <table class="w-full whitespace-nowrap text-left text-sm">
                                    <thead class="border-b border-gray-200 bg-gray-50 text-gray-600">
                                        <tr>
                                            <th class="px-4 py-3 font-medium">Nama</th>
                                            <th class="px-4 py-3 font-medium">No. Telp</th>
                                            <th class="px-4 py-3 font-medium">Peran</th>
                                            <th class="px-4 py-3 font-medium">Tanggal daftar</th>
                                            <th class="px-4 py-3 text-right font-medium">Aksi</th>
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y divide-gray-100">
                                        @foreach ($k['data'] as $user)
                                            <tr>
                                                {{-- Nama dan email --}}
                                                <td class="px-4 py-3">
                                                    <div class="flex items-center gap-3">
                                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-100 font-semibold text-blue-600">
                                                            {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                                                        </div>
                                                        <div>
                                                            <p class="font-semibold text-gray-900">{{ $user->name }}</p>
                                                            <p class="text-gray-500">{{ $user->email }}</p>
                                                        </div>
                                                    </div>
                                                </td>

                                                <td class="px-4 py-3 text-gray-600">{{ $user->contact ?: '-' }}</td>

                                                {{-- Peran --}}
                                                <td class="px-4 py-3 text-gray-600">
                                                    {{ $roleLabels[$user->role] ?? '-' }}
                                                </td>

                                                <td class="px-4 py-3 text-gray-600">
                                                    {{ $user->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '-' }}
                                                </td>

                                                {{-- Aksi di sebelah kanan --}}
                                                <td class="px-4 py-3">
                                                    @if ($user->id === auth()->id())
                                                        <p class="text-right text-gray-400">Akun kamu</p>
                                                    @elseif ($k['menunggu'])
                                                        {{-- Menunggu persetujuan: pilih role lalu Setujui, atau Tolak --}}
                                                        <form method="POST"
                                                              action="{{ route('owner.akun.update', $user->uuid) }}"
                                                              class="flex items-center justify-end gap-2">
                                                            @csrf
                                                            @method('PUT')

                                                            <select name="role" required aria-label="Role {{ $user->name }}" class="rounded-lg border border-gray-200 py-2 pl-3 pr-8 text-sm">
                                                                <option value="" disabled selected>Pilih role</option>
                                                                <option value="ppic_bahanbaku">PPIC Bahan Baku</option>
                                                                <option value="admin">Admin</option>
                                                                <option value="owner">Owner</option>
                                                            </select>

                                                            <button type="submit" name="is_active" value="1" class="rounded-lg bg-black px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                                                                Setujui
                                                            </button>

                                                            <button type="submit" name="is_active" value="0" formnovalidate
                                                                    onclick="return confirm({{ Js::from('Tolak pendaftaran ' . $user->name . '?') }})"
                                                                    class="rounded-lg border border-red-200 px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50">
                                                                Tolak
                                                            </button>
                                                        </form>
                                                    @else
                                                        <form method="POST"
                                                              action="{{ route('owner.akun.update', $user->uuid) }}"
                                                              class="flex items-center justify-end gap-2"
                                                              @submit.prevent="tanya($event, {{ $user->is_active ? 'true' : 'false' }}, {{ Js::from($user->name) }})">
                                                            @csrf
                                                            @method('PUT')

                                                            <select name="role" aria-label="Role {{ $user->name }}" class="rounded-lg border border-gray-200 py-2 pl-3 pr-8 text-sm">
                                                                <option value="" @selected(! $user->role)>Pilih role</option>
                                                                <option value="ppic_bahanbaku" @selected($user->role === 'ppic_bahanbaku')>PPIC Bahan Baku</option>
                                                                <option value="admin" @selected($user->role === 'admin')>Admin</option>
                                                                <option value="owner" @selected($user->role === 'owner')>Owner</option>
                                                            </select>

                                                            <select name="is_active" aria-label="Status {{ $user->name }}" class="rounded-lg border border-gray-200 py-2 pl-3 pr-8 text-sm">
                                                                <option value="1" @selected($user->is_active)>Aktif</option>
                                                                <option value="0" @selected(! $user->is_active)>Nonaktif</option>
                                                            </select>

                                                            <button type="submit" class="rounded-lg bg-black px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                                                                Simpan
                                                            </button>
                                                        </form>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

        {{-- Pop up konfirmasi aktif / nonaktif --}}
        <div x-show="buka" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
             x-transition.opacity>
            <div @click.outside="buka = false"
                 class="w-full max-w-lg rounded-2xl bg-white shadow-xl"
                 x-transition>
                <div class="px-6 pb-5 pt-6">
                    <h3 class="text-xl font-semibold text-gray-900"
                        x-text="nonaktif ? 'Yakin nonaktifkan akun ini?' : 'Yakin aktifkan akun ini?'"></h3>

                    <p class="mt-3 text-gray-500" x-show="nonaktif">
                        Akun <span class="font-semibold text-gray-900" x-text="nama"></span>
                        tidak akan bisa masuk sampai diaktifkan kembali.
                    </p>
                    <p class="mt-3 text-gray-500" x-show="! nonaktif">
                        Akun <span class="font-semibold text-gray-900" x-text="nama"></span>
                        akan bisa masuk kembali ke sistem.
                    </p>
                </div>

                <div class="flex justify-end gap-2 border-t border-gray-200 px-6 py-4">
                    <button type="button" @click="buka = false"
                            class="rounded-lg border border-gray-200 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Batal
                    </button>
                    <button type="button" @click="lanjut()"
                            class="rounded-lg bg-black px-5 py-2.5 text-sm font-medium text-white hover:bg-gray-800"
                            x-text="nonaktif ? 'Ya, nonaktifkan' : 'Ya, aktifkan'"></button>
                </div>
            </div>
        </div>
    </div>

    @include('partials.toast')
@endsection