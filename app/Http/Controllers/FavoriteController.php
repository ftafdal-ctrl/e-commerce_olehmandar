<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Support\Facades\Auth;

class FavoriteController extends Controller
{
    public function index()
    {
        $products = Auth::user()->favoriteProducts()
            ->with(['category', 'variants'])
            ->where('is_active', true)
            ->paginate(12);

        return view('products.favorites', compact('products'));
    }

    public function toggle(Product $product)
    {
        abort_unless($product->is_active, 404);

        $favorites = Auth::user()->favoriteProducts();
        $isFavorite = $favorites->whereKey($product->id)->exists();

        if ($isFavorite) {
            $favorites->detach($product->id);
        } else {
            $favorites->attach($product->id);
        }

        return back()->with('success', $isFavorite ? 'Produk dihapus dari favorit.' : 'Produk ditambahkan ke favorit.');
    }
}
