@extends('layouts.app')
@section('title', 'Rekap Stok')

@section('content')
    @php
        $hariIni  = now('Asia/Jakarta');
        $tgl      = fn (string $t) => Carbon\Carbon::parse($t)->format('d/m/Y');
        $angka    = fn (int $v) => $v === 0 ? '' : $v;

        $pintas = [
            'Hari ini'  => [$hariIni->toDateString(), $hariIni->toDateString()],
            '7 hari'    => [$hariIni->copy()->subDays(6)->toDateString(), $hariIni->toDateString()],
            'Bulan ini' => [$hariIni->copy()->startOfMonth()->toDateString(), $hariIni->toDateString()],
        ];
    @endphp

    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-gray-900">Rekap Stok Gudang Bahan Baku</h1>
            <p class="mt-1 text-sm text-gray-500">
                Periode <strong class="text-gray-900">{{ $tgl($dari) }} - {{ $tgl($sampai) }}</strong>
            </p>
        </div>

        <div class="no-print flex flex-wrap items-end gap-2">
            <form method="GET" action="{{ route('ppic.rekap.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="dari" class="mb-1 block text-xs font-medium text-gray-500">Dari</label>
                    <input id="dari" name="dari" type="date" value="{{ $dari }}" required
                        class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="sampai" class="mb-1 block text-xs font-medium text-gray-500">Sampai</label>
                    <input id="sampai" name="sampai" type="date" value="{{ $sampai }}" required
                        class="rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm">
                </div>

                <button type="submit"
                    class="rounded-lg bg-black px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                    Tampilkan
                </button>
            </form>
        </div>
    </div>

    @if ($errors->any())
        <div class="no-print mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="no-print mb-4 flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap gap-2">
            @foreach ($pintas as $label => [$d, $s])
                <a href="{{ route('ppic.rekap.index', ['dari' => $d, 'sampai' => $s]) }}"
                   class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div>
            <a href="{{ route('ppic.rekap.unduh', ['dari' => $dari, 'sampai' => $sampai]) }}"
               class="rounded-lg bg-black px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                Unduh
            </a>
        </div>
    </div>

    @if (count($kelompok) === 0)
        <div class="rounded-xl border border-gray-200 bg-white p-6 text-center text-gray-400 shadow-sm">
            Belum ada supplier.
        </div>
    @else
        <div
            x-data="{
                tab: {{ $kelompok[0]['id'] }},
                ada: @js(collect($kelompok)->pluck('id')),

                init() {
                    try {
                        const simpan = parseInt(localStorage.getItem('tabRekap'));
                        if (this.ada.includes(simpan)) this.tab = simpan;
                    } catch (e) {}
                },

                pilih(id) {
                    this.tab = id;
                    try { localStorage.setItem('tabRekap', id); } catch (e) {}
                },
            }"
        >
            {{-- Tab per supplier --}}
            <div class="no-print mb-3 flex flex-wrap gap-2">
                @foreach ($kelompok as $k)
                    <button type="button" @click="pilih({{ $k['id'] }})"
                        :class="tab === {{ $k['id'] }}
                            ? 'bg-black text-white'
                            : 'border border-gray-200 bg-white text-gray-900 hover:bg-gray-50'"
                        class="rounded-lg px-4 py-2 text-sm font-medium">
                        {{ $k['supplier'] }}
                    </button>
                @endforeach
            </div>

            @foreach ($kelompok as $k)
                <div x-show="tab === {{ $k['id'] }}" x-cloak class="rekap-tabel">
                    <p class="judul-cetak mb-1 font-semibold">{{ $k['supplier'] }}</p>

                    <div class="overflow-x-auto rounded-xl border border-gray-300 bg-white shadow-sm">
                        <table class="w-full whitespace-nowrap border-collapse text-sm">
                            <thead class="bg-gray-100 text-center font-semibold text-gray-900">
                                <tr>
                                    <th rowspan="2" class="border border-gray-300 px-3 py-2">NO</th>
                                    <th rowspan="2" class="border border-gray-300 px-3 py-2 text-left">CODE BARANG</th>
                                    <th rowspan="2" class="border border-gray-300 px-3 py-2 text-left">KWALITAS</th>
                                    <th colspan="2" class="border border-gray-300 px-3 py-2">UKURAN</th>
                                    <th rowspan="2" class="border border-gray-300 px-3 py-2">STOK AWAL</th>
                                    <th rowspan="2" class="border border-gray-300 px-3 py-2">BARANG MASUK</th>
                                    <th rowspan="2" class="border border-gray-300 px-3 py-2">TANGGAL DATANG</th>
                                    <th rowspan="2" class="border border-gray-300 px-3 py-2">PENGAMBILAN WIP</th>
                                    <th rowspan="2" class="border border-gray-300 px-3 py-2">RUSAK</th>
                                    <th rowspan="2" class="border border-gray-300 px-3 py-2">STOK AKHIR</th>
                                </tr>
                                <tr>
                                    <th class="border border-gray-300 px-3 py-2">P</th>
                                    <th class="border border-gray-300 px-3 py-2">L</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse ($k['baris'] as $b)
                                    <tr class="hover:bg-gray-50">
                                        <td class="border border-gray-300 px-3 py-2 text-center">{{ $loop->iteration }}</td>
                                        <td class="border border-gray-300 px-3 py-2">{{ $b['kode'] }}</td>
                                        <td class="border border-gray-300 px-3 py-2">{{ $b['kualitas'] }}</td>
                                        <td class="border border-gray-300 px-3 py-2 text-center">{{ $b['p'] }}</td>
                                        <td class="border border-gray-300 px-3 py-2 text-center">{{ $b['l'] }}</td>
                                        <td class="border border-gray-300 px-3 py-2 text-center">{{ $b['awal'] }}</td>
                                        <td class="border border-gray-300 px-3 py-2 text-center">{{ $angka($b['masuk']) }}</td>
                                        <td class="border border-gray-300 px-3 py-2 text-center">{{ $b['tgl_datang'] }}</td>
                                        <td class="border border-gray-300 px-3 py-2 text-center">{{ $angka($b['keluar']) }}</td>
                                        <td class="border border-gray-300 px-3 py-2 text-center">{{ $angka($b['rusak']) }}</td>
                                        <td class="border border-gray-300 px-3 py-2 text-center font-semibold {{ $b['akhir'] <= 0 ? 'text-red-600' : 'text-gray-900' }}">
                                            {{ $b['akhir'] }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="11" class="border border-gray-300 px-3 py-6 text-center text-gray-400">
                                            Belum ada bahan baku untuk {{ $k['supplier'] }}.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <script>
    (() => {
        if ('scrollRestoration' in history) {
            history.scrollRestoration = 'manual';
        }

        const keAtas = () => {
            window.scrollTo(0, 0);
        };

        window.addEventListener('pageshow', keAtas);
        window.addEventListener('load', keAtas, { once: true });

        requestAnimationFrame(keAtas);
    })();
    </script>

@endsection