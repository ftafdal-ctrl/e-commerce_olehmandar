@extends('layouts.app')

@section('title', 'Produk Favorit')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <h1 class="text-2xl font-bold text-mandar-700 mb-6">Produk Favorit</h1>

    @if(session('success'))
        <div class="mb-4 rounded-lg bg-green-50 p-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif

    @if($products->isNotEmpty())
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-5">
            @foreach($products as $product)
                @include('products._card', ['product' => $product])
            @endforeach
        </div>
        <div class="mt-8">{{ $products->links() }}</div>
    @else
        <div class="text-center py-20">
            <p class="text-gray-500 mb-5">Belum ada produk favorit.</p>
            <a href="{{ route('products.index') }}" class="btn-primary">Jelajahi Produk</a>
        </div>
    @endif
</div>
@endsection
