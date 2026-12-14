<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CartController extends Controller
{
    public function __construct(protected CartService $cartService) {}

    public function index()
    {
        $cart = $this->cartService->getCart();
        $total = 0;

        if ($cart) {
            $total = $cart->items->sum(fn($item) => $item->subtotal);
        }

        return view('cart.index', compact('cart', 'total'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'product_id'    => 'required|exists:products,id',
            'quantity'      => 'required|integer|min:1',
            'variant_id'    => [
                'required',
                'integer',
                Rule::exists('product_variants', 'id')->where('product_id', $request->input('product_id')),
            ],
        ]);

        $added = $this->cartService->addItem(
            $request->product_id,
            $request->quantity,
            $request->variant_id
        );

        if ($added === 0) {
            return back()->with('error', 'Stok produk sudah habis.');
        }

        if ($added < $request->quantity) {
            return back()
                ->with('success', $added . ' produk ditambahkan ke keranjang.')
                ->with('warning', 'Jumlah disesuaikan dengan stok yang tersedia.');
        }

        return back()->with('success', 'Produk berhasil ditambahkan ke keranjang!');
    }

    public function update(Request $request, int $id)
    {
        $request->validate(['quantity' => 'required|integer|min:0']);

        $updated = $this->cartService->updateItem($id, $request->quantity);

        if (! $updated) {
            return back()->with('warning', 'Jumlah keranjang disesuaikan dengan stok yang tersedia.');
        }

        return back()->with('success', 'Keranjang diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->cartService->removeItem($id);

        return back()->with('success', 'Produk dihapus dari keranjang.');
    }
}
