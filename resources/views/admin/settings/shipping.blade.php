@extends('layouts.admin')

@section('title', 'Pengaturan Ongkir')
@section('page-title', 'Pengaturan Ongkir')

@section('content')
<div class="max-w-xl bg-white rounded-xl border border-gray-100 shadow-sm p-6">
    @if(session('success'))
        <div class="mb-4 rounded-lg bg-green-50 p-3 text-sm text-green-700">{{ session('success') }}</div>
    @endif
    <p class="text-sm text-gray-600 mb-5">Ongkir tetap ini ditambahkan satu kali ke setiap pesanan. Informasikan nominalnya kepada pembeli sebelum checkout.</p>
    <form action="{{ route('admin.settings.shipping.update') }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label for="shipping_fee" class="block text-sm font-medium text-gray-700 mb-1">Ongkir tetap (Rp)</label>
            <input id="shipping_fee" type="number" name="shipping_fee" value="{{ old('shipping_fee', $settings->shipping_fee) }}" min="0" max="100000000" required
                   class="w-full border border-gray-300 rounded-lg px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-mandar-500">
            @error('shipping_fee') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="btn-primary">Simpan Ongkir</button>
    </form>
</div>
@endsection
