<div x-data="{ tampil: false, url: '', jenis: '', nama: '' }"
    @konfirmasi-hapus.window="url = $event.detail.url; jenis = $event.detail.jenis; nama = $event.detail.nama; tampil = true"
    @keydown.escape.window="tampil = false"
    x-show="tampil" x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">

    <div @click.outside="tampil = false" role="dialog" aria-modal="true"
        class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-lg">

        <div class="p-6">
            <h2 class="text-lg font-semibold text-gray-900">
                Yakin hapus <span x-text="jenis"></span> ini?
            </h2>
            <p class="mt-2 text-sm text-gray-500">
                Data <strong class="break-all text-gray-900" x-text="nama"></strong>
                akan dihapus dan tidak bisa dikembalikan.
            </p>
        </div>

        <div class="flex items-center justify-end gap-2 border-t border-gray-200 px-6 py-4">
            <button type="button" @click="tampil = false"
                class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">
                Batal
            </button>

            <form method="POST" :action="url">
                @csrf
                @method('DELETE')
                <button type="submit"
                    class="rounded-lg bg-black px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                    Ya, hapus
                </button>
            </form>
        </div>
    </div>
</div>