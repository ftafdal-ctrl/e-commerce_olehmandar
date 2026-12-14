@extends('layouts.app')

@section('title', $product->name)

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    {{-- Breadcrumb --}}
    <nav class="text-sm text-gray-500 mb-6 flex items-center gap-2">
        <a href="{{ route('home') }}" class="hover:text-mandar-600">Beranda</a>
        <span>/</span>
        <a href="{{ route('products.index') }}" class="hover:text-mandar-600">Produk</a>
        <span>/</span>
        <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="hover:text-mandar-600">{{ $product->category->name }}</a>
        <span>/</span>
        <span class="text-gray-800 font-medium">{{ $product->name }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-10">

        {{-- Product Image --}}
        <div class="card overflow-hidden">
            @if($product->image)
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full aspect-square object-cover">
            @else
                <div class="aspect-square bg-cream-50 flex items-center justify-center text-gray-200">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-32 w-32" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
            @endif
        </div>

        {{-- Product Info --}}
        <div class="flex flex-col">
            <span class="text-mandar-500 font-medium text-sm mb-2">{{ $product->category->name }}</span>
            <h1 class="text-3xl font-bold text-gray-800 mb-3">{{ $product->name }}</h1>
            <div class="flex items-center gap-3 mb-4 text-sm">
                @if($product->reviews_count)
                    <span class="text-amber-500 font-semibold">★ {{ number_format($product->reviews_avg_rating, 1, ',', '.') }}</span>
                    <a href="#reviews" class="text-gray-500 hover:text-mandar-600">{{ $product->reviews_count }} ulasan</a>
                @else
                    <span class="text-gray-400">Belum ada ulasan</span>
                @endif
                @auth
                    <form action="{{ route('products.favorite', $product) }}" method="POST" class="ml-auto">
                        @csrf
                        <button type="submit" class="text-sm {{ $isFavorite ? 'text-red-600' : 'text-gray-500' }}">
                            {{ $isFavorite ? '♥ Hapus dari Favorit' : '♡ Simpan ke Favorit' }}
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="ml-auto text-sm text-mandar-600 hover:underline">Masuk untuk menyimpan favorit</a>
                @endauth
            </div>

            <div class="flex items-center gap-4 mb-4">
                <span class="text-sm text-gray-500">Mulai dari</span>
                <span class="text-3xl font-bold text-mandar-600">Rp {{ number_format($product->variants->min('price') ?? $product->price, 0, ',', '.') }}</span>
            </div>

            @if($product->stock > 0)
                <span class="inline-flex items-center gap-1 text-green-600 text-sm font-medium mb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    Tersedia ({{ $product->stock }} tersisa)
                </span>
            @else
                <span class="inline-flex items-center gap-1 text-red-500 text-sm font-medium mb-4">
                    Stok Habis
                </span>
            @endif

            <p class="text-gray-600 text-sm leading-relaxed mb-6">{{ $product->description }}</p>
            @if($product->ingredients || $product->shelf_life || $product->storage_instructions)
                <dl class="mb-6 space-y-2 rounded-lg bg-cream-50 p-4 text-sm">
                    @if($product->ingredients)
                        <div><dt class="font-semibold text-gray-700">Komposisi</dt><dd class="text-gray-600">{{ $product->ingredients }}</dd></div>
                    @endif
                    @if($product->shelf_life)
                        <div><dt class="font-semibold text-gray-700">Masa Simpan</dt><dd class="text-gray-600">{{ $product->shelf_life }}</dd></div>
                    @endif
                    @if($product->storage_instructions)
                        <div><dt class="font-semibold text-gray-700">Penyimpanan</dt><dd class="text-gray-600">{{ $product->storage_instructions }}</dd></div>
                    @endif
                </dl>
            @endif

            @if($product->stock > 0)
                <form action="{{ route('cart.store') }}" method="POST" class="space-y-4" id="addToCartForm">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">

                    {{-- Pilihan Berat --}}
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Pilih Berat</label>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            @foreach($product->variants as $variant)
                                <label class="weight-option flex-1 cursor-pointer">
                                    <input type="radio" name="variant_id" value="{{ $variant->id }}" class="sr-only" {{ $loop->first ? 'checked' : '' }} required>
                                    <div class="weight-label border-2 border-gray-200 rounded-xl p-3 text-center transition">
                                        <p class="font-bold text-gray-700 text-sm">{{ $variant->weight_label }}</p>
                                        <p class="text-gray-600 font-semibold text-base mt-0.5">{{ $variant->formatted_price }}</p>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Qty & Tombol --}}
                    <div class="flex gap-3 items-center">
                        <div class="flex items-center border border-gray-300 rounded-lg">
                            <button type="button" onclick="decrementQty()" class="px-4 py-2.5 text-gray-600 hover:text-mandar-600 font-bold text-lg">−</button>
                            <input type="number" id="qty" name="quantity" value="1" min="1" max="{{ $product->stock }}"
                                   class="w-16 text-center border-x border-gray-300 py-2.5 text-sm focus:outline-none">
                            <button type="button" onclick="incrementQty({{ $product->stock }})" class="px-4 py-2.5 text-gray-600 hover:text-mandar-600 font-bold text-lg">+</button>
                        </div>
                        <button type="submit" class="flex-1 btn-primary py-2.5">
                            Tambah ke Keranjang
                        </button>
                    </div>
                </form>

                <style>
                    input[type="radio"]:checked + .weight-label {
                        border-color: #8B1A1A;
                        background-color: #fdf4f4;
                    }
                    input[type="radio"]:checked + .weight-label p { color: #8B1A1A; }
                    .weight-label { transition: all 0.15s ease; }
                </style>
            @else
                <button disabled class="w-full bg-gray-200 text-gray-400 font-semibold py-3 px-5 rounded-lg cursor-not-allowed">
                    Stok Habis
                </button>
            @endif

            <section id="reviews" class="mt-14">
                <h2 class="text-xl font-bold text-mandar-700 mb-5">Ulasan Pembeli</h2>
                @if($errors->any())
                    <div class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>
                @endif
                @if($reviewableOrders->isNotEmpty())
                    <form action="{{ route('products.reviews.store', $product) }}" method="POST" enctype="multipart/form-data" class="card p-5 mb-6">
                        @csrf
                        <label for="review-order" class="block text-sm font-medium text-gray-700 mb-2">Pilih pesanan yang sudah diterima</label>
                        <select id="review-order" name="order_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm mb-3" required>
                            @foreach($reviewableOrders as $reviewOrder)
                                <option value="{{ $reviewOrder->id }}">{{ $reviewOrder->order_number }}</option>
                            @endforeach
                        </select>
                        <label for="review-rating" class="block text-sm font-medium text-gray-700 mb-2">Penilaian</label>
                        <select id="review-rating" name="rating" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm mb-3" required>
                            <option value="5">★★★★★ - Sangat puas</option>
                            <option value="4">★★★★☆ - Puas</option>
                            <option value="3">★★★☆☆ - Cukup</option>
                            <option value="2">★★☆☆☆ - Kurang puas</option>
                            <option value="1">★☆☆☆☆ - Tidak puas</option>
                        </select>
                        <textarea name="comment" rows="3" maxlength="2000" placeholder="Ceritakan pengalaman Anda (opsional)"
                                  class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm mb-3">{{ old('comment') }}</textarea>
                        <label for="review-image" class="block text-sm font-medium text-gray-700 mb-2">Foto produk (opsional)</label>
                        <input id="review-image" type="file" name="image" accept="image/jpeg,image/png,image/webp"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm mb-3">
                        @error('image') <p class="mb-3 text-xs text-red-600">{{ $message }}</p> @enderror
                        <button type="submit" class="btn-primary">Kirim Ulasan</button>
                    </form>
                @endif

                @forelse($product->reviews as $review)
                    <article class="card p-5 mb-3">
                        <div class="flex items-center justify-between">
                            <p class="font-semibold text-gray-800">{{ $review->user->name }}</p>
                            <span class="text-amber-500">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                        </div>
                        <p class="text-xs text-green-700 mt-1">Pembelian terverifikasi</p>
                        @if($review->comment)
                            <p class="text-sm text-gray-600 mt-2">{{ $review->comment }}</p>
                        @endif
                        @if($review->image)
                            <img src="{{ asset('storage/' . $review->image) }}" alt="Foto ulasan dari {{ $review->user->name }}"
                                 class="mt-3 max-h-64 rounded-lg object-cover">
                        @endif
                    </article>
                @empty
                    <p class="text-sm text-gray-500">Belum ada ulasan untuk produk ini.</p>
                @endforelse
            </section>
        </div>
    </div>

    {{-- Related Products --}}
    @if($related->count())
        <div class="mt-14">
            <h2 class="text-xl font-bold text-mandar-700 mb-6">Produk Serupa</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-5">
                @foreach($related as $rel)
                    @include('products._card', ['product' => $rel])
                @endforeach
            </div>
        </div>
    @endif
</div>

<script>
function decrementQty() {
    const input = document.getElementById('qty');
    if (parseInt(input.value) > 1) input.value = parseInt(input.value) - 1;
}
function incrementQty(max) {
    const input = document.getElementById('qty');
    if (parseInt(input.value) < max) input.value = parseInt(input.value) + 1;
}
</script>
@endsection
