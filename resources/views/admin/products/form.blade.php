@extends('layouts.admin')

@section('title', $product ? 'Edit Produk' : 'Tambah Produk')
@section('page-title', $product ? 'Edit Produk' : 'Tambah Produk')

@section('content')
<div class="max-w-2xl">
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
        <form action="{{ $product ? route('admin.products.update', $product) : route('admin.products.store') }}"
              method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @if($product) @method('PUT') @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nama Produk *</label>
                    <input type="text" name="name" value="{{ old('name', $product?->name) }}"
                           class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-mandar-500 @error('name') border-red-400 @enderror" required>
                    @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Kategori *</label>
                    <select name="category_id"
                            class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-mandar-500 @error('category_id') border-red-400 @enderror" required>
                        <option value="">Pilih Kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ old('category_id', $product?->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <div class="flex items-center justify-between mb-2">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Varian Berat dan Harga *</label>
                            <p class="text-xs text-gray-400 mt-1">Tambahkan satu atau lebih pilihan. Berat diisi dalam gram.</p>
                        </div>
                        <button type="button" id="add-variant" class="text-sm text-mandar-600 hover:underline">+ Tambah varian</button>
                    </div>
                    @error('variants') <p class="mb-2 text-xs text-red-600">{{ $message }}</p> @enderror
                    @php
                        $variantRows = old('variants', $product
                            ? $product->variants->map(fn ($variant) => ['weight_grams' => $variant->weight_grams, 'price' => $variant->price])->all()
                            : [['weight_grams' => '', 'price' => '']]);
                    @endphp
                    <div id="variants" class="space-y-2">
                        @foreach($variantRows as $index => $variant)
                            <div class="variant-row grid grid-cols-1 sm:grid-cols-[1fr_1fr_auto] gap-2 items-start">
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Berat (gram)</label>
                                    <input type="number" name="variants[{{ $index }}][weight_grams]" value="{{ $variant['weight_grams'] }}" min="1"
                                           class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-mandar-500" required>
                                    @error("variants.$index.weight_grams") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Harga (Rp)</label>
                                    <input type="number" name="variants[{{ $index }}][price]" value="{{ $variant['price'] }}" min="0"
                                           class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-mandar-500" required>
                                    @error("variants.$index.price") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <button type="button" class="remove-variant mt-6 px-3 py-2 text-sm text-red-500 hover:text-red-700" aria-label="Hapus varian">Hapus</button>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Stok *</label>
                    <input type="number" name="stock" value="{{ old('stock', $product?->stock ?? 0) }}" min="0"
                           class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-mandar-500 @error('stock') border-red-400 @enderror" required>
                    @error('stock') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Komposisi / Bahan</label>
                    <textarea name="ingredients" rows="2"
                              class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-mandar-500">{{ old('ingredients', $product?->ingredients) }}</textarea>
                    @error('ingredients') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Masa Simpan</label>
                    <input type="text" name="shelf_life" value="{{ old('shelf_life', $product?->shelf_life) }}"
                           placeholder="Contoh: 14 hari setelah produksi"
                           class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-mandar-500">
                    @error('shelf_life') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Petunjuk Penyimpanan</label>
                    <textarea name="storage_instructions" rows="2"
                              class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-mandar-500">{{ old('storage_instructions', $product?->storage_instructions) }}</textarea>
                    @error('storage_instructions') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                    <textarea name="description" rows="4"
                              class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-mandar-500">{{ old('description', $product?->description) }}</textarea>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Gambar Produk</label>
                    @if($product?->image)
                        <img src="{{ $product->image_url }}" class="w-32 h-32 object-cover rounded-lg mb-2">
                    @endif
                    <input type="file" name="image" accept="image/*"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-mandar-500">
                    <p class="text-xs text-gray-400 mt-1">Format: JPG, PNG, WEBP. Maks 3MB.</p>
                    @error('image') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" id="is_active" name="is_active" value="1"
                           {{ old('is_active', $product?->is_active ?? true) ? 'checked' : '' }}
                           class="rounded border-gray-300 text-mandar-600 focus:ring-mandar-500">
                    <label for="is_active" class="text-sm font-medium text-gray-700">Produk Aktif (tampil di toko)</label>
                </div>
            </div>

            <div class="flex gap-3 pt-2 border-t border-gray-100">
                <button type="submit" class="btn-primary">{{ $product ? 'Simpan Perubahan' : 'Tambah Produk' }}</button>
                <a href="{{ route('admin.products.index') }}" class="btn-outline">Batal</a>
            </div>
        </form>
    </div>
</div>

<template id="variant-row-template">
    <div class="variant-row grid grid-cols-1 sm:grid-cols-[1fr_1fr_auto] gap-2 items-start">
        <div>
            <label class="block text-xs text-gray-500 mb-1">Berat (gram)</label>
            <input type="number" name="variants[__INDEX__][weight_grams]" min="1"
                   class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-mandar-500" required>
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">Harga (Rp)</label>
            <input type="number" name="variants[__INDEX__][price]" min="0"
                   class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-mandar-500" required>
        </div>
        <button type="button" class="remove-variant mt-6 px-3 py-2 text-sm text-red-500 hover:text-red-700" aria-label="Hapus varian">Hapus</button>
    </div>
</template>

<script>
let nextVariantIndex = {{ max(array_keys($variantRows) ?: [0]) + 1 }};
const variantsContainer = document.getElementById('variants');
document.getElementById('add-variant').addEventListener('click', () => {
    const template = document.getElementById('variant-row-template').innerHTML;
    variantsContainer.insertAdjacentHTML('beforeend', template.split('__INDEX__').join(nextVariantIndex++));
});
variantsContainer.addEventListener('click', (event) => {
    if (event.target.closest('.remove-variant')) {
        event.target.closest('.variant-row').remove();
    }
});
</script>
@endsection
