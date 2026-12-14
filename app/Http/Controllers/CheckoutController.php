<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Services\CartService;
use App\Services\OrderNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(
        protected CartService $cartService,
        protected OrderNotificationService $notifications
    ) {
    }

    public function index()
    {
        $cart = $this->cartService->getCart();

        if (!$cart || $cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang Anda masih kosong.');
        }

        $subtotal = $cart->items->sum(fn ($item) => $item->subtotal);
        $shippingFee = StoreSetting::current()->shipping_fee;
        $total = $subtotal + $shippingFee;

        return view('checkout.index', compact('cart', 'subtotal', 'shippingFee', 'total'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'shipping_name'        => 'required|string|max:100',
            'shipping_phone'       => 'required|string|max:20',
            'shipping_address'     => 'required|string|max:500',
            'shipping_city'        => 'required|string|max:100',
            'shipping_province'    => 'required|string|max:100',
            'shipping_courier'     => 'required|in:JNE,J&T,SiCepat,POS Indonesia,Lainnya',
            'shipping_postal_code' => 'nullable|string|max:10',
            'notes'                => 'nullable|string|max:500',
        ]);

        $cart = $this->cartService->getCart();

        if (!$cart || $cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang Anda masih kosong.');
        }

        $order = DB::transaction(function () use ($validated, $cart) {
            $productIds = $cart->items->pluck('product_id')->unique();
            $products = Product::whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($cart->items->groupBy('product_id') as $productId => $items) {
                $product = $products->get($productId);
                $requestedQuantity = $items->sum('quantity');
                if (! $product || ! $product->is_active || $requestedQuantity > $product->stock) {
                    throw ValidationException::withMessages([
                        'stock' => 'Stok ' . ($product?->name ?? 'salah satu produk') . ' tidak mencukupi. Perbarui keranjang sebelum checkout.',
                    ]);
                }
            }

            $subtotal = $cart->items->sum(fn ($item) => $item->subtotal);
            $shippingFee = StoreSetting::current()->shipping_fee;
            $total = $subtotal + $shippingFee;

            // Buat order
            $order = Order::create([
                'user_id'              => Auth::id(),
                'order_number'         => $this->generateOrderNumber(),
                'status'               => 'pending',
                'total_amount'         => $total,
                'shipping_fee'         => $shippingFee,
                'shipping_courier'     => $validated['shipping_courier'],
                'shipping_name'        => $validated['shipping_name'],
                'shipping_phone'       => $validated['shipping_phone'],
                'shipping_address'     => $validated['shipping_address'],
                'shipping_city'        => $validated['shipping_city'],
                'shipping_province'    => $validated['shipping_province'],
                'shipping_postal_code' => $validated['shipping_postal_code'] ?? null,
                'notes'                => $validated['notes'] ?? null,
            ]);

            // Buat order items
            foreach ($cart->items as $item) {
                $price = $item->price_at_add ?? $item->product->getPriceForWeight($item->weight_option ?? '500g');

                OrderItem::create([
                    'order_id'      => $order->id,
                    'product_id'    => $item->product_id,
                    'product_name'  => $item->product->name . ' (' . $item->weight_label . ')',
                    'product_price' => $price,
                    'quantity'      => $item->quantity,
                    'variant_weight_grams' => $item->variant_weight_grams,
                    'subtotal'      => $price * $item->quantity,
                ]);

                // Kurangi stok
                $item->product->decrement('stock', $item->quantity);
            }

            // Kosongkan cart
            $this->cartService->clearCart();

            return $order;
        });

        $notificationFailures = $this->notifications->send(
            $order,
            'Pesanan ' . $order->order_number . ' berhasil dibuat. Total pembayaran: ' . $order->formatted_total . '. Status: ' . $order->status_label . '.'
        );

        return redirect()
            ->route('checkout.success', $order->order_number)
            ->with('notification_warnings', $notificationFailures);
    }

    public function success(string $orderNumber)
    {
        $order = Order::with('items')
            ->where('order_number', $orderNumber)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('checkout.success', compact('order'));
    }

    protected function generateOrderNumber(): string
    {
        $date   = now()->format('Ymd');
        $prefix = 'MDR-' . $date . '-';
        $last   = Order::where('order_number', 'like', $prefix . '%')->count();
        return $prefix . str_pad($last + 1, 4, '0', STR_PAD_LEFT);
    }
}
