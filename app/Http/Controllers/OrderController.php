<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    public function __construct(protected CartService $cartService)
    {
    }

    public function index()
    {
        $orders = Order::with('payment')
            ->where('user_id', Auth::id())
            ->latest()
            ->paginate(10);

        return view('orders.index', compact('orders'));
    }

    public function show(string $orderNumber)
    {
        $order = Order::with(['items.product', 'payment', 'shippingStatuses.updatedBy'])
            ->where('order_number', $orderNumber)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('orders.show', compact('order'));
    }

    public function reorder(string $orderNumber)
    {
        $order = Order::with('items')
            ->where('order_number', $orderNumber)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $added = 0;
        $unavailable = 0;

        foreach ($order->items as $item) {
            if (! $item->product_id || ! $item->variant_weight_grams) {
                $unavailable++;
                continue;
            }

            $variant = ProductVariant::where('product_id', $item->product_id)
                ->where('weight_grams', $item->variant_weight_grams)
                ->first();

            if (! $variant || ! $variant->product->is_active || $variant->product->stock < 1) {
                $unavailable++;
                continue;
            }

            $quantityAdded = $this->cartService->addItem($item->product_id, $item->quantity, $variant->id);
            if ($quantityAdded > 0) {
                $added++;
            }
            if ($quantityAdded < $item->quantity) {
                $unavailable++;
            }
        }

        if ($added === 0) {
            return redirect()->route('orders.show', $orderNumber)
                ->with('warning', 'Produk pada pesanan ini sudah tidak tersedia dengan varian yang sama.');
        }

        $message = $added . ' item pesanan ditambahkan ke keranjang.';
        if ($unavailable > 0) {
            $message .= ' ' . $unavailable . ' item dilewati karena sudah tidak tersedia.';
        }

        return redirect()->route('cart.index')->with('success', $message);
    }

    public function destroy(string $orderNumber)
    {
        $order = Order::with('payment')
            ->where('order_number', $orderNumber)
            ->where('user_id', Auth::id())
            ->where('status', 'delivered')
            ->firstOrFail();

        $proofImage = $order->payment?->proof_image;
        $reviewImages = $order->productReviews()->whereNotNull('image')->pluck('image');

        DB::transaction(function () use ($order) {
            $order->delete();
        });

        if ($proofImage && ! Storage::disk('public')->delete($proofImage)) {
            Log::warning('Could not delete payment proof for deleted order.', [
                'order_number' => $orderNumber,
                'proof_image' => $proofImage,
            ]);

            return redirect()->route('orders.index')
                ->with('warning', 'Riwayat pesanan dihapus, tetapi file bukti pembayaran gagal dihapus.');
        }

        foreach ($reviewImages as $image) {
            if (! Storage::disk('public')->delete($image)) {
                Log::warning('Could not delete review photo for deleted order.', [
                    'order_number' => $orderNumber,
                    'image' => $image,
                ]);

                return redirect()->route('orders.index')
                    ->with('warning', 'Riwayat pesanan dihapus, tetapi sebagian foto ulasan gagal dihapus.');
            }
        }

        return redirect()->route('orders.index')->with('success', 'Riwayat pesanan berhasil dihapus.');
    }
}
