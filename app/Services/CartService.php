<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartService
{
    protected Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function getOrCreateCart(): Cart
    {
        if (Auth::check()) {
            return Cart::firstOrCreate(['user_id' => Auth::id()]);
        }

        $sessionId = $this->request->session()->get('cart_session_id');
        if (!$sessionId) {
            $sessionId = \Illuminate\Support\Str::uuid();
            $this->request->session()->put('cart_session_id', $sessionId);
        }

        return Cart::firstOrCreate(['session_id' => $sessionId]);
    }

    /**
     * Tambah produk ke keranjang dengan opsi berat.
     */
    public function addItem(int $productId, int $quantity, int $variantId): int
    {
        $product      = Product::where('is_active', true)->findOrFail($productId);
        $variant      = ProductVariant::where('product_id', $productId)->findOrFail($variantId);
        $cart         = $this->getOrCreateCart();
        $priceAtAdd   = $variant->price;

        // Cari item dengan produk & varian yang sama.
        $item = $cart->items()
            ->where('product_id', $productId)
            ->where('product_variant_id', $variantId)
            ->first();
        $quantityInOtherVariants = $cart->items()
            ->where('product_id', $productId)
            ->where('product_variant_id', '!=', $variantId)
            ->sum('quantity');
        $availableQuantity = max(0, $product->stock - $quantityInOtherVariants);

        if ($availableQuantity < 1) {
            return 0;
        }

        if ($item) {
            $newQty = $item->quantity + $quantity;
            $updatedQuantity = min($newQty, $availableQuantity);
            $quantityAdded = max(0, $updatedQuantity - $item->quantity);
            $item->update(['quantity' => $updatedQuantity]);
        } else {
            $quantityToAdd = min($quantity, $availableQuantity);
            if ($quantityToAdd < 1) {
                return 0;
            }

            $cart->items()->create([
                'product_id'    => $productId,
                'product_variant_id' => $variantId,
                'quantity'      => $quantityToAdd,
                'weight_label'  => $variant->weight_label,
                'variant_weight_grams' => $variant->weight_grams,
                'price_at_add'  => $priceAtAdd,
            ]);
            $quantityAdded = $quantityToAdd;
        }

        $this->updateCartCount($cart);

        return $quantityAdded;
    }

    public function updateItem(int $cartItemId, int $quantity): bool
    {
        $item = CartItem::findOrFail($cartItemId);
        $this->authorizeItem($item);

        if ($quantity < 1) {
            $item->delete();
        } else {
            $otherQuantity = $item->cart->items()
                ->where('product_id', $item->product_id)
                ->where('id', '!=', $item->id)
                ->sum('quantity');
            $availableQuantity = max(0, $item->product->stock - $otherQuantity);

            if ($availableQuantity < 1) {
                $item->delete();
                $this->updateCartCount($item->cart);

                return false;
            }

            $adjustedQuantity = min($quantity, $availableQuantity);
            $item->update(['quantity' => $adjustedQuantity]);
        }

        $this->updateCartCount($item->cart);

        return $quantity < 1 || $adjustedQuantity === $quantity;
    }

    public function removeItem(int $cartItemId): void
    {
        $item = CartItem::findOrFail($cartItemId);
        $this->authorizeItem($item);
        $cart = $item->cart;
        $item->delete();
        $this->updateCartCount($cart);
    }

    public function getCart(): ?Cart
    {
        if (Auth::check()) {
            return Cart::with(['items.product.category', 'items.variant'])
                ->where('user_id', Auth::id())
                ->first();
        }

        $sessionId = $this->request->session()->get('cart_session_id');
        if (!$sessionId) return null;

        return Cart::with(['items.product.category', 'items.variant'])
            ->where('session_id', $sessionId)
            ->first();
    }

    public function clearCart(): void
    {
        $cart = $this->getCart();
        if ($cart) {
            $cart->items()->delete();
            $this->request->session()->put('cart_count', 0);
        }
    }

    protected function updateCartCount(Cart $cart): void
    {
        $count = $cart->items()->sum('quantity');
        $this->request->session()->put('cart_count', $count);
    }

    protected function authorizeItem(CartItem $item): void
    {
        $cart = $this->getOrCreateCart();
        if ($item->cart_id !== $cart->id) {
            abort(403);
        }
    }
}
