
<div
    x-data="{
        opsi: @js($kodeUsulan ?? ($opsiSupplier ?? [])),

        supplierId: @js((string) old('supplier_id', $bahan->supplier_id ?? '')),
        kualitasId: @js((string) old('kualitas_id', $bahan->kualitas_id ?? '')),
        kodeBarang: @js(old('kode_barang', $bahan->kode_barang ?? '')),
        bukaKode: false,

        get daftarKode() {
            const semua = this.opsi[this.supplierId] || [];
            const cari = (this.kodeBarang || '').trim().toUpperCase();

            return cari
                ? semua.filter(k => k.toUpperCase().includes(cari) && k.toUpperCase() !== cari)
                : semua;
        },

        pilihKode(k) {
            this.kodeBarang = k;
            this.bukaKode = false;
        },

        gantiSupplier() {
            this.kodeBarang = '';
            this.bukaKode = false;
        }
    }"
>
    <div class="grid gap-4 md:grid-cols-2">

        {{-- Supplier --}}
        <div>
            <label for="supplier_id" class="mb-1 block text-sm font-medium text-gray-900">
                Supplier
            </label>

            <div class="relative">
                <select
                    id="supplier_id"
                    name="supplier_id"
                    x-model="supplierId"
                    @change="gantiSupplier()"
                    required
                    class="w-full appearance-none rounded-lg border border-gray-200 py-2 pl-3 pr-10 text-sm"
                >
                    <option value="">Pilih supplier</option>

                    @foreach ($suppliers as $supplier)
                        <option value="{{ $supplier->id }}">
                            {{ $supplier->nama }}
                        </option>
                    @endforeach
                </select>

                <svg
                    class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500"
                    viewBox="0 0 20 20"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                >
                    <path d="M5 8l5 5 5-5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </div>

            @error('supplier_id')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Kualitas --}}
        <div>
            <label for="kualitas_id" class="mb-1 block text-sm font-medium text-gray-900">
                Kualitas
            </label>

            <div class="relative">
                <select
                    id="kualitas_id"
                    name="kualitas_id"
                    x-model="kualitasId"
                    required
                    class="w-full appearance-none rounded-lg border border-gray-200 py-2 pl-3 pr-10 text-sm"
                >
                    <option value="">Pilih kualitas</option>

                    @foreach ($daftarKualitas as $item)
                        <option
                            value="{{ $item->id }}"
                            @selected(old('kualitas_id', $bahan->kualitas_id) == $item->id)
                        >
                            {{ $item->kode }}
                        </option>
                    @endforeach
                </select>

                <svg
                    class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500"
                    viewBox="0 0 20 20"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                >
                    <path d="M5 8l5 5 5-5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </div>

            @error('kualitas_id')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Kode Barang --}}
        <div
            class="relative md:col-span-2"
            @click.outside="bukaKode = false"
            @keydown.escape="bukaKode = false"
        >
            <label for="kode_barang" class="mb-1 block text-sm font-medium text-gray-900">
                Kode barang
            </label>

            <div class="relative">
                <input
                    id="kode_barang"
                    name="kode_barang"
                    type="text"
                    x-model="kodeBarang"
                    @focus="bukaKode = true"
                    @input="bukaKode = true"
                    required
                    maxlength="50"
                    autocomplete="off"
                    placeholder="Pilih atau ketik kode barang"
                    class="w-full rounded-lg border border-gray-200 px-3 py-2 pr-10 text-sm"
                >

                <button
                    type="button"
                    @click="bukaKode = !bukaKode"
                    tabindex="-1"
                    aria-label="Pilih kode barang"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-500 hover:text-gray-900"
                >
                    <svg
                        class="h-4 w-4 transition-transform"
                        :class="bukaKode ? 'rotate-180' : ''"
                        viewBox="0 0 20 20"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                    >
                        <path d="M5 8l5 5 5-5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>
            </div>

            <ul
                x-show="bukaKode && daftarKode.length"
                x-cloak
                class="absolute z-20 mt-1 max-h-60 w-full overflow-auto rounded-lg border border-gray-200 bg-white py-1 shadow-lg"
            >
                <template x-for="k in daftarKode" :key="k">
                    <li>
                        <button
                            type="button"
                            @click="pilihKode(k)"
                            class="block w-full px-3 py-2 text-left text-sm text-gray-900 hover:bg-gray-100"
                            x-text="k"
                        ></button>
                    </li>
                </template>
            </ul>

            <p class="mt-1 text-xs text-gray-400">
                Pilih dari daftar, atau ketik sendiri kalau berbeda (misalnya UJK-SHEET BPK HERU).
            </p>

            @error('kode_barang')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Panjang dan Lebar --}}
        @foreach (['panjang' => 'Panjang', 'lebar' => 'Lebar'] as $field => $judul)
            <div>
                <label for="{{ $field }}" class="mb-1 block text-sm font-medium text-gray-900">
                    {{ $judul }}
                </label>

                <input
                    id="{{ $field }}"
                    name="{{ $field }}"
                    type="number"
                    value="{{ old($field, $bahan->$field) }}"
                    required
                    min="1"
                    class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm"
                >

                @error($field)
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        @endforeach

    </div>

    {{-- Stok saat tambah bahan baru --}}
    @unless ($bahan->exists)
        <div class="border-t border-gray-200 pt-4">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-gray-900">
                    Stok
                </h2>

                <button
                    type="button"
                    @click="$refs.stokAwal.classList.toggle('hidden')"
                    class="rounded-lg border border-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50"
                >
                    Tampilkan / Sembunyikan stok awal
                </button>
            </div>

            {{-- Stok awal --}}
            <div x-ref="stokAwal" class="hidden">
                <label for="stok_awal" class="mb-1 block text-sm font-medium text-gray-900">
                    Stok awal
                </label>

                <input
                    id="stok_awal"
                    name="stok_awal"
                    type="number"
                    value="{{ old('stok_awal') }}"
                    min="0"
                    max="1000000"
                    class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm"
                >

                @error('stok_awal')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Barang datang --}}
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <div>
                    <label for="tanggal_datang" class="mb-1 block text-sm font-medium text-gray-900">
                        Tanggal datang
                    </label>

                    <input
                        id="tanggal_datang"
                        name="tanggal_datang"
                        type="date"
                        value="{{ old('tanggal_datang') }}"
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm"
                    >

                    @error('tanggal_datang')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="qty_datang" class="mb-1 block text-sm font-medium text-gray-900">
                        Qty datang
                    </label>

                    <input
                        id="qty_datang"
                        name="qty_datang"
                        type="number"
                        value="{{ old('qty_datang') }}"
                        min="1"
                        max="1000000"
                        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm"
                    >

                    @error('qty_datang')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>
    @endunless

    {{-- Koreksi transaksi terakhir saat edit --}}
    @if ($bahan->exists && ! empty($catatanTerakhir))
        <div class="mt-6 border-t border-gray-200 pt-4">

            <h2 class="text-sm font-semibold text-gray-900">
                Koreksi stok
            </h2>

            <p class="mb-3 text-xs text-gray-400">
                Ubah QTY pada transaksi terakhir.
            </p>

            <input
                type="hidden"
                name="koreksi_jenis"
                value="{{ $catatanTerakhir['jenis'] }}"
            >

            <input
                type="hidden"
                name="koreksi_id"
                value="{{ $catatanTerakhir['id'] }}"
            >

            {{-- Qty --}}
            <label for="koreksi_qty" class="mb-1 block text-sm font-medium text-gray-900">
                Qty datang terakhir
                <span class="font-normal text-gray-400">
                    ({{ $catatanTerakhir['judul'] }})
                </span>
            </label>

            <input
                id="koreksi_qty"
                name="koreksi_qty"
                type="number"
                required
                min="1"
                max="1000000"
                value="{{ old('koreksi_qty', $catatanTerakhir['qty']) }}"
                class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm"
            >

            @error('koreksi_qty')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror

            {{-- Detail tanggal dan surat jalan di bawah Qty --}}
            <div class="mt-4 grid gap-4 rounded-xl border border-gray-200 bg-gray-50 p-4 md:grid-cols-2">

                <div>
                    <p class="text-sm text-gray-500">
                        Tanggal datang terakhir
                    </p>

                    <p class="mt-1 font-semibold text-gray-900">
                        {{ $catatanTerakhir['tanggal'] }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">
                        Nomor surat jalan
                    </p>

                    <p class="mt-1 font-semibold text-gray-900">
                        {{ $catatanTerakhir['surat_jalan'] }}
                    </p>
                </div>

            </div>
        </div>
    @endif

    {{-- Tombol --}}
    <div class="mt-6 flex justify-end gap-2">
        <a
            href="{{ route('ppic.bahan-baku.index') }}"
            class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-900"
        >
            Batal
        </a>

        <button
            type="submit"
            class="rounded-lg bg-black px-4 py-2 text-sm font-medium text-white hover:bg-gray-800"
        >
            Simpan
        </button>
    </div>
</div>
