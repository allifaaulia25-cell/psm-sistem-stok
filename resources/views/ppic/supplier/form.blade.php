@foreach ([
    'kode' => 'Kode',
    'nama' => 'Nama supplier',
    'nama_kontak' => 'Nama Kontak',
    'telepon' => 'No. Telepon',
] as $field => $label)
    <div>
        <label for="{{ $field }}" class="mb-1 block text-sm font-medium text-gray-900">{{ $label }}</label>
        <input id="{{ $field }}" name="{{ $field }}" type="text" value="{{ old($field, $supplier->$field) }}"
            @required(in_array($field, ['kode', 'nama']))
            class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">
        @error($field)
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
@endforeach

<div>
    <label for="alamat" class="mb-1 block text-sm font-medium text-gray-900">Alamat</label>
    <textarea name="alamat" id="alamat" rows="3" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm">{{ old('alamat', $supplier->alamat) }}</textarea>
    @error('alamat')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>

<div class="flex justify-end gap-2">
    <a href="{{ route('ppic.supplier.index') }}" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-900">Batal</a>
    <button type="submit" class="rounded-lg bg-black px-4 py-2 text-sm font-medium text-white">Simpan</button>
</div>