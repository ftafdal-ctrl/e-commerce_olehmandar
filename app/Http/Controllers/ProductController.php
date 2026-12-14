<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $maxPriceRules = ['nullable', 'numeric', 'min:0'];
        if ($request->filled('min_price')) {
            $maxPriceRules[] = 'gte:min_price';
        }

        $validated = $request->validate([
            'min_price' => 'nullable|numeric|min:0',
            'max_price' => $maxPriceRules,
            'in_stock' => 'nullable|boolean',
            'search' => 'nullable|string|max:100',
        ]);

        $categories = Category::withCount(['products' => fn($q) => $q->where('is_active', true)])->get();

        $query = Product::with(['category', 'variants'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->where('is_active', true);

        if ($request->filled('category')) {
            $query->whereHas('category', fn($q) => $q->where('slug', $request->category));
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->toString();
            $query->where(function ($products) use ($search) {
                $products->where('name', 'like', '%' . $search . '%')
                    ->orWhere('description', 'like', '%' . $search . '%')
                    ->orWhere('ingredients', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('min_price')) {
            $query->where('price', '>=', $validated['min_price']);
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', $validated['max_price']);
        }

        if ($request->boolean('in_stock')) {
            $query->where('stock', '>', 0);
        }

        if ($request->filled('sort')) {
            match ($request->sort) {
                'price_asc'  => $query->orderBy('price', 'asc'),
                'price_desc' => $query->orderBy('price', 'desc'),
                'newest'     => $query->latest(),
                default      => $query->latest(),
            };
        } else {
            $query->latest();
        }

        $products = $query->paginate(12)->withQueryString();

        return view('products.index', compact('products', 'categories'));
    }

    public function show(string $slug)
    {
        $product = Product::with(['category', 'variants', 'reviews'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $related = Product::with(['category', 'variants'])
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->take(4)
            ->get();

        $isFavorite = Auth::check() && Auth::user()->favoriteProducts()
            ->whereKey($product->id)
            ->exists();
        $reviewableOrders = Auth::check()
            ? Auth::user()->orders()
                ->where('status', 'delivered')
                ->whereHas('items', fn ($query) => $query->where('product_id', $product->id))
                ->whereDoesntHave('productReviews', fn ($query) => $query->where('product_id', $product->id))
                ->latest()
                ->get()
            : collect();

        return view('products.show', compact('product', 'related', 'isFavorite', 'reviewableOrders'));
    }
}
