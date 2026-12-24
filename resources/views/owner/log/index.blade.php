@extends('layouts.app')
@section('title', 'Log Aktivitas')

@section('content')
    @include('partials.toast')

    @php
        $zona = 'Asia/Jakarta';

        $namaAksi = ['create' => 'Tambah', 'update' => 'Ubah', 'delete' => 'Hapus'];
        $labelAksi = [
            'create' => 'border-green-200 bg-green-50 text-green-700',
            'update' => 'border-yellow-200 bg-yellow-50 text-yellow-700',
            'delete' => 'border-red-200 bg-red-50 text-red-600',
        ];

        // Tab kategori log. Kunci kosong = semua kategori.
        $daftarKategori = [
            ''          => 'Semua',
            'audit'     => 'Aktivitas',
            'keamanan'  => 'Keamanan',
            'error'     => 'Error',
            'performa'  => 'Performa',
            'infra'     => 'Infra',
        ];
        $kategoriAktif = (string) request('kategori', '');

        // Level log
        $namaLevel = ['info' => 'Info', 'warning' => 'Warning', 'error' => 'Error', 'critical' => 'Critical'];
        $labelLevel = [
            'info'     => 'border-blue-200 bg-blue-50 text-blue-700',
            'warning'  => 'border-yellow-200 bg-yellow-50 text-yellow-700',
            'error'    => 'border-red-200 bg-red-50 text-red-600',
            'critical' => 'border-red-700 bg-red-600 text-white',
        ];

        // Nama kolom di pop up Detail. Kolom teknis disembunyikan.
        $namaKolom = [
            'qty' => 'Qty', 'tanggal' => 'Tanggal', 'tanggal_ambil' => 'Tanggal ambil',
            'tanggal_datang' => 'Tanggal datang', 'jenis' => 'Jenis', 'stok_fisik' => 'Stok fisik',
            'keterangan' => 'Keterangan', 'catatan' => 'Keterangan', 'no_voucher' => 'No. voucher',
            'item' => 'Item', 'nama_pengambil' => 'Pengambil', 'status' => 'Status',
            'alasan_batal' => 'Alasan batal', 'no_surat_jalan' => 'No. surat jalan',
            'kode_barang' => 'Kode barang', 'panjang' => 'Panjang', 'lebar' => 'Lebar',
            'kode' => 'Kode', 'nama' => 'Nama', 'nama_kontak' => 'Nama kontak',
            'telepon' => 'Telepon', 'alamat' => 'Alamat', 'is_active' => 'Status akun',
            'name' => 'Nama', 'email' => 'Email', 'role' => 'Role', 'contact' => 'Kontak',
            'disetujui_at' => 'Disetujui pada',
        ];
        $kolomSembunyi = [
            'id', 'uuid', 'bahan_baku_id', 'supplier_id', 'kualitas_id',
            'dicatat_oleh', 'user_id', 'email_verified_at',
        ];

        // Nama kolom khusus untuk konteks log teknis (keamanan, error, performa, dst.)
        $namaKonteks = [
            'request_id' => 'Request ID', 'ip' => 'Alamat IP', 'user_agent' => 'User agent',
            'url' => 'URL', 'method' => 'Method', 'status' => 'Status', 'duration_ms' => 'Durasi (ms)',
            'query_count' => 'Jumlah query', 'memory_mb' => 'Memori (MB)', 'sql' => 'SQL',
            'file' => 'File', 'line' => 'Baris', 'app_version' => 'Versi aplikasi',
            'service' => 'Layanan', 'job' => 'Job', 'queue' => 'Antrian', 'attempt' => 'Percobaan',
            'error' => 'Pesan error', 'reason' => 'Alasan', 'version' => 'Versi', 'commit' => 'Commit',
        ];

        // Kunci yang nilainya selalu disamarkan, sebagai pengaman terakhir di tampilan.
        $kolomRahasia = ['password', 'password_confirmation', 'token', 'api_key', 'authorization', 'secret', 'card_number'];

        // Rapikan tanggal dan jam di pop up Detail (contoh: 2026-12-18T00:00:00.000000Z menjadi 18/12/2026)
        $formatNilai = function ($nilai) use ($zona) {
            if (! is_string($nilai)) {
                return $nilai;
            }

            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
                return \Illuminate\Support\Carbon::parse($nilai)->format('d/m/Y');
            }

            if (preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}/', $nilai)) {
                $waktu = \Illuminate\Support\Carbon::parse($nilai);

                // Kolom tanggal saja (jam 00:00:00) cukup ditampilkan tanggalnya
                if ($waktu->format('H:i:s') === '00:00:00') {
                    return $waktu->format('d/m/Y');
                }

                return $waktu->timezone($zona)->format('d/m/Y H:i');
            }

            return $nilai;
        };

        // Daftar (misalnya item voucher) tampil sebagai "A, B, C", bukan ["A","B","C"]
        $daftarKeTeks = function ($nilai) {
            if (is_string($nilai) && str_starts_with($nilai, '[')) {
                $uraian = json_decode($nilai, true);

                if (is_array($uraian)) {
                    $nilai = $uraian;
                }
            }

            if (is_array($nilai) && array_is_list($nilai) && collect($nilai)->every(fn ($x) => is_scalar($x))) {
                return $nilai ? implode(', ', $nilai) : '-';
            }

            return $nilai;
        };

        $terjemah = function (?array $data) use ($namaKolom, $kolomSembunyi, $formatNilai, $daftarKeTeks) {
            if (! $data) {
                return null;
            }

            $hasil = [];

            foreach ($data as $kolom => $nilai) {
                if (in_array($kolom, $kolomSembunyi, true)) {
                    continue;
                }

                $nilai = $daftarKeTeks($nilai);

                if ($kolom === 'is_active') {
                    $nilai = $nilai ? 'Aktif' : 'Nonaktif';
                }

                $hasil[$namaKolom[$kolom] ?? \Illuminate\Support\Str::headline($kolom)] = is_scalar($nilai) || $nilai === null
                    ? $formatNilai($nilai)
                    : json_encode($nilai);
            }

            return $hasil ?: null;
        };

        $samarkan = function ($nilai) use (&$samarkan, $kolomRahasia) {
            if (! is_array($nilai)) {
                return $nilai;
            }

            foreach ($nilai as $k => $v) {
                $nilai[$k] = in_array(strtolower((string) $k), $kolomRahasia, true)
                    ? '***masked***'
                    : $samarkan($v);
            }

            return $nilai;
        };

        $terjemahKonteks = function (?array $data) use ($samarkan, $namaKonteks, $formatNilai) {
            if (! $data) {
                return null;
            }

            $hasil = [];

            foreach ($samarkan($data) as $kolom => $nilai) {
                $hasil[$namaKonteks[$kolom] ?? \Illuminate\Support\Str::headline((string) $kolom)] = is_scalar($nilai) || $nilai === null
                    ? $formatNilai($nilai)
                    : json_encode($nilai, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            return $hasil ?: null;
        };

        // Pagination
        $halaman = $logs->currentPage();
        $terakhir = $logs->lastPage();
        $awal = max(1, $halaman - 2);
        $akhir = min($terakhir, $halaman + 2);
    @endphp

    <h1 class="mb-4 text-xl font-semibold text-gray-900">Log Aktivitas</h1>

    {{-- RINGKASAN (opsional: tampil kalau controller mengirim $ringkasan) --}}
    @isset($ringkasan)
        <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach (['total' => ['Total event', 'text-gray-900'], 'warning' => ['Warning', 'text-yellow-700'], 'error' => ['Error', 'text-red-600'], 'critical' => ['Critical', 'text-red-700']] as $kunci => [$nama, $warna])
                <div class="rounded-xl border border-gray-200 bg-white px-4 py-3 shadow-sm">
                    <p class="text-sm text-gray-500">{{ $nama }}</p>
                    <p class="text-2xl font-semibold {{ $warna }}">{{ number_format($ringkasan[$kunci] ?? 0, 0, ',', '.') }}</p>
                </div>
            @endforeach
        </div>
    @endisset

    {{-- TAB KATEGORI --}}
    <nav class="mb-4 flex flex-wrap gap-2" aria-label="Kategori log">
        @foreach ($daftarKategori as $kode => $nama)
            <a href="{{ route('owner.log.index', array_merge(request()->except('kategori', 'page'), ['kategori' => $kode !== '' ? $kode : null])) }}"
                @class([
                    'rounded-lg px-3 py-1.5 text-sm font-medium',
                    'bg-black text-white' => $kategoriAktif === $kode,
                    'border border-gray-200 bg-white text-gray-900 hover:bg-gray-50' => $kategoriAktif !== $kode,
                ])
                @if ($kategoriAktif === $kode) aria-current="page" @endif>
                {{ $nama }}
            </a>
        @endforeach
    </nav>

    {{-- TABEL --}}
    <div class="overflow-x-auto rounded-xl border border-gray-300 bg-white shadow-sm">
        <table class="w-full whitespace-nowrap border-collapse text-sm">
            <thead class="bg-gray-100 text-center font-semibold text-gray-900">
                <tr>
                    <th class="border border-gray-300 px-3 py-2">TGL TRANSAKSI</th>
                    <th class="border border-gray-300 px-3 py-2">LEVEL</th>
                    <th class="border border-gray-300 px-3 py-2">KATEGORI</th>
                    <th class="border border-gray-300 px-3 py-2">TINDAKAN</th>
                    <th class="border border-gray-300 px-3 py-2">JENIS DATA / EVENT</th>
                    <th class="border border-gray-300 px-3 py-2">EMAIL</th>
                    <th class="border border-gray-300 px-3 py-2">ALAMAT IP</th>
                    <th class="border border-gray-300 px-3 py-2">DETAIL</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($logs as $log)
                    @php
                        $level = $log->level ?? 'info';
                        $kategori = $log->kategori ?? 'audit';
                        $lama = $terjemah($log->data_lama);
                        $baru = $terjemah($log->data_baru);
                        $konteks = $terjemahKonteks(array_filter(
                            ['request_id' => $log->request_id ?? null] + (is_array($log->konteks ?? null) ? $log->konteks : []),
                            fn ($v) => $v !== null
                        ));
                    @endphp

                    <tr @class(['hover:bg-gray-50', 'bg-red-50/40' => in_array($level, ['error', 'critical'], true)])>
                        <td class="border border-gray-300 px-3 py-2 text-center">
                            {{ $log->created_at->timezone($zona)->format('d/m/Y H:i:s') }}
                        </td>
                        <td class="border border-gray-300 px-3 py-2 text-center">
                            <span class="inline-block cursor-default select-none rounded-lg border px-3 py-1 text-xs font-semibold {{ $labelLevel[$level] ?? 'border-gray-200 bg-gray-50 text-gray-700' }}">
                                {{ $namaLevel[$level] ?? $level }}
                            </span>
                        </td>
                        <td class="border border-gray-300 px-3 py-2 text-center text-gray-600">
                            {{ $daftarKategori[$kategori] ?? \Illuminate\Support\Str::headline($kategori) }}
                        </td>
                        <td class="border border-gray-300 px-3 py-2 text-center">
                            @if ($log->aksi)
                                {{-- Label saja, tidak bisa diklik --}}
                                <span class="inline-block cursor-default select-none rounded-lg border px-3 py-1 text-xs font-semibold {{ $labelAksi[$log->aksi] ?? 'border-gray-200 bg-gray-50 text-gray-700' }}">
                                    {{ $namaAksi[$log->aksi] ?? $log->aksi }}
                                </span>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="border border-gray-300 px-3 py-2 text-gray-900">
                            @if ($kategori === 'audit')
                                <span class="font-semibold">
                                    {{ $log->referensi ?: (\App\Support\PencatatLog::NAMA_TIPE[$log->tipe ?? $log->modul] ?? ($log->tipe ?? $log->modul)) }}
                                </span>
                            @else
                                <span class="font-mono text-xs font-semibold">{{ $log->event ?? '-' }}</span>
                                @if ($log->keterangan)
                                    <span class="block max-w-xs truncate text-xs text-gray-500" title="{{ $log->keterangan }}">{{ $log->keterangan }}</span>
                                @endif
                            @endif
                        </td>
                        <td class="border border-gray-300 px-3 py-2 text-gray-600">
                            {{ $log->user?->email ?? '-' }}
                        </td>
                        <td class="border border-gray-300 px-3 py-2 text-center font-mono text-xs text-gray-600">
                            {{ $log->ip ?: '-' }}
                        </td>
                        <td class="border border-gray-300 px-3 py-2 text-center">
                            @if ($lama || $baru || $konteks)
                                <button type="button" x-data
                                    @click="$dispatch('detail-log', {
                                        judul: @js($log->keterangan ?: ($log->event ?? 'Detail log')),
                                        lama: @js($lama),
                                        baru: @js($baru),
                                        konteks: @js($konteks)
                                    })"
                                    class="rounded-lg bg-black px-3 py-1.5 font-medium text-white hover:bg-gray-800">
                                    Detail
                                </button>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="border border-gray-300 px-3 py-6 text-center text-gray-400">
                            Belum ada aktivitas tercatat.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- PAGINATION (selalu tampil) --}}
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-gray-500">
            @if ($logs->total())
                Menampilkan
                <strong class="text-gray-900">{{ $logs->firstItem() }}</strong>
                sampai
                <strong class="text-gray-900">{{ $logs->lastItem() }}</strong>
                dari
                <strong class="text-gray-900">{{ $logs->total() }}</strong>
                aktivitas
            @else
                Tidak ada data
            @endif
        </p>

        <nav class="flex flex-wrap items-center gap-1" aria-label="Halaman">
            @if ($logs->onFirstPage())
                <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm text-gray-300">Sebelumnya</span>
            @else
                <a href="{{ $logs->previousPageUrl() }}"
                    class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm font-medium text-gray-900 hover:bg-gray-50">Sebelumnya</a>
            @endif

            @if ($awal > 1)
                <a href="{{ $logs->url(1) }}"
                    class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm font-medium text-gray-900 hover:bg-gray-50">1</a>
                @if ($awal > 2)
                    <span class="px-1 text-gray-400">…</span>
                @endif
            @endif

            @for ($i = $awal; $i <= $akhir; $i++)
                @if ($i === $halaman)
                    <span class="rounded-lg bg-black px-3 py-1.5 text-sm font-medium text-white">{{ $i }}</span>
                @else
                    <a href="{{ $logs->url($i) }}"
                        class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm font-medium text-gray-900 hover:bg-gray-50">{{ $i }}</a>
                @endif
            @endfor

            @if ($akhir < $terakhir)
                @if ($akhir < $terakhir - 1)
                    <span class="px-1 text-gray-400">…</span>
                @endif
                <a href="{{ $logs->url($terakhir) }}"
                    class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm font-medium text-gray-900 hover:bg-gray-50">{{ $terakhir }}</a>
            @endif

            @if ($logs->hasMorePages())
                <a href="{{ $logs->nextPageUrl() }}"
                    class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm font-medium text-gray-900 hover:bg-gray-50">Berikutnya</a>
            @else
                <span class="cursor-not-allowed rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm text-gray-300">Berikutnya</span>
            @endif
        </nav>
    </div>

    {{-- POP UP DETAIL: konteks log, atau data sebelum dan sesudah --}}
    <div x-data="{ tampil: false, judul: '', lama: {}, baru: {}, konteks: {} }"
        @detail-log.window="judul = $event.detail.judul; lama = $event.detail.lama || {}; baru = $event.detail.baru || {}; konteks = $event.detail.konteks || {}; tampil = true"
        @keydown.escape.window="tampil = false"
        x-show="tampil" x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">

        <div @click.outside="tampil = false" role="dialog" aria-modal="true"
            class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-lg">

            <div class="p-6">
                <h2 class="text-lg font-semibold text-gray-900" x-text="judul"></h2>

                {{-- Konteks (request ID, IP, durasi, dst.) --}}
                <div class="mt-4" x-show="Object.keys(konteks).length > 0">
                    <p class="mb-2 text-sm font-semibold text-gray-900">Konteks</p>
                    <dl class="space-y-1 text-sm">
                        <template x-for="[k, v] in Object.entries(konteks)" :key="k">
                            <div class="flex justify-between gap-3 border-b border-gray-100 pb-1">
                                <dt class="shrink-0 text-gray-500" x-text="k"></dt>
                                <dd class="break-all text-right font-medium text-gray-900" x-text="v ?? '-'"></dd>
                            </div>
                        </template>
                    </dl>
                </div>

                {{-- Sebelum dan sesudah (log perubahan data) --}}
                <div class="mt-4 grid gap-4 sm:grid-cols-2"
                    x-show="Object.keys(lama).length > 0 || Object.keys(baru).length > 0">
                    <div>
                        <p class="mb-2 text-sm font-semibold text-gray-900">Sebelum</p>
                        <template x-if="Object.keys(lama).length === 0">
                            <p class="text-sm text-gray-400">-</p>
                        </template>
                        <dl class="space-y-1 text-sm">
                            <template x-for="[k, v] in Object.entries(lama)" :key="k">
                                <div class="flex justify-between gap-3 border-b border-gray-100 pb-1">
                                    <dt class="text-gray-500" x-text="k"></dt>
                                    <dd class="text-right font-medium text-gray-900" x-text="v ?? '-'"></dd>
                                </div>
                            </template>
                        </dl>
                    </div>

                    <div>
                        <p class="mb-2 text-sm font-semibold text-gray-900">Sesudah</p>
                        <template x-if="Object.keys(baru).length === 0">
                            <p class="text-sm text-gray-400">-</p>
                        </template>
                        <dl class="space-y-1 text-sm">
                            <template x-for="[k, v] in Object.entries(baru)" :key="k">
                                <div class="flex justify-between gap-3 border-b border-gray-100 pb-1">
                                    <dt class="text-gray-500" x-text="k"></dt>
                                    <dd class="text-right font-medium text-gray-900" x-text="v ?? '-'"></dd>
                                </div>
                            </template>
                        </dl>
                    </div>
                </div>
            </div>

            <div class="flex justify-end border-t border-gray-200 px-6 py-4">
                <button type="button" @click="tampil = false"
                    class="rounded-lg bg-black px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                    Tutup
                </button>
            </div>
        </div>
    </div>
@endsection