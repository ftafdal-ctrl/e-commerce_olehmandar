<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProductReviewController extends Controller
{
    public function store(Request $request, Product $product)
    {
        $validated = $request->validate([
            'order_id' => 'required|integer',
            'rating' => 'required|integer|between:1,5',
            'comment' => 'nullable|string|max:2000',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
        ]);

        $order = Auth::user()->orders()
            ->whereKey($validated['order_id'])
            ->where('status', 'delivered')
            ->whereHas('items', fn ($query) => $query->where('product_id', $product->id))
            ->first();

        if (! $order) {
            throw ValidationException::withMessages([
                'order_id' => 'Ulasan hanya dapat diberikan untuk produk yang sudah diterima.',
            ]);
        }

        $review = ProductReview::firstOrNew([
            'product_id' => $product->id,
            'order_id' => $order->id,
        ]);
        $oldImage = $review->image;
        $review->fill([
            'user_id' => Auth::id(),
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);
        if ($request->hasFile('image')) {
            $review->image = $request->file('image')->store('reviews', 'public');
        }
        $review->save();

        if ($oldImage && $request->hasFile('image') && ! Storage::disk('public')->delete($oldImage)) {
            report(new \RuntimeException('Could not delete the previous review photo: '.$oldImage));
        }

        return back()->with('success', 'Terima kasih, ulasan Anda berhasil disimpan.');
    }
}
