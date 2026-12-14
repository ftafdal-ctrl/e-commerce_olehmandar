<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['category', 'variants']);

        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $products   = $query->latest()->paginate(15)->withQueryString();
        $categories = Category::all();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create()
    {
        $categories = Category::all();
        return view('admin.products.form', ['product' => null, 'categories' => $categories]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name'        => 'required|string|max:200',
            'description' => 'nullable|string',
            'ingredients' => 'nullable|string|max:5000',
            'shelf_life' => 'nullable|string|max:150',
            'storage_instructions' => 'nullable|string|max:2000',
            'variants'    => 'required|array|min:1',
            'variants.*.weight_grams' => 'required|integer|min:1|distinct',
            'variants.*.price' => 'required|numeric|min:0',
            'stock'       => 'required|integer|min:0',
            'image'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
            'is_active'   => 'boolean',
        ]);

        $variants = $validated['variants'];
        unset($validated['variants']);
        $validated['price'] = collect($variants)->min('price');
        $validated['slug']      = Str::slug($validated['name']) . '-' . Str::random(4);
        $validated['is_active'] = $request->boolean('is_active', true);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        DB::transaction(function () use ($validated, $variants) {
            $product = Product::create($validated);
            $product->variants()->createMany($variants);
        });

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product)
    {
        $categories = Category::all();
        $product->load('variants');
        return view('admin.products.form', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name'        => 'required|string|max:200',
            'description' => 'nullable|string',
            'ingredients' => 'nullable|string|max:5000',
            'shelf_life' => 'nullable|string|max:150',
            'storage_instructions' => 'nullable|string|max:2000',
            'variants'    => 'required|array|min:1',
            'variants.*.weight_grams' => 'required|integer|min:1|distinct',
            'variants.*.price' => 'required|numeric|min:0',
            'stock'       => 'required|integer|min:0',
            'image'       => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
            'is_active'   => 'boolean',
        ]);

        $variants = $validated['variants'];
        unset($validated['variants']);
        $validated['price'] = collect($variants)->min('price');
        $validated['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            if ($product->image) Storage::disk('public')->delete($product->image);
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        DB::transaction(function () use ($product, $validated, $variants) {
            $product->update($validated);
            $product->variants()->delete();
            $product->variants()->createMany($variants);
        });

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        if ($product->image) Storage::disk('public')->delete($product->image);
        $reviewImages = $product->reviews()->whereNotNull('image')->pluck('image');
        $product->delete();

        $failedReviewImages = [];
        foreach ($reviewImages as $image) {
            if (! Storage::disk('public')->delete($image)) {
                $failedReviewImages[] = $image;
            }
        }

        if ($failedReviewImages) {
            Log::warning('Could not delete product review photos after product deletion.', [
                'product_id' => $product->id,
                'images' => $failedReviewImages,
            ]);

            return redirect()->route('admin.products.index')
                ->with('warning', 'Produk dihapus, tetapi sebagian foto ulasan gagal dihapus.');
        }

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil dihapus.');
    }
}
