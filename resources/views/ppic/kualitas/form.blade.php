<div>
    <label for="kode" class="mb-1 block text-sm font-medium text-gray-900">Kode kualitas</label>
    <input id="kode" name="kode" type="text" value="{{ old('kode', $kualitas->kode) }}" required maxlength="100" autofocus
        class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">
    @error('kode')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div class="flex justify-end gap-2">
    <a href="{{ route('ppic.kualitas.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-900">Batal</a>
    <button type="submit" class="rounded-lg bg-black px-4 py-2 text-sm font-medium text-white">Simpan</button>
</div>