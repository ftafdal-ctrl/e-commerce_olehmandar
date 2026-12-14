<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommerceEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_admin_can_update_shipping_fee_and_checkout_includes_it_in_total(): void
    {
        $admin = $this->createUser('admin');
        $buyer = $this->createUser('buyer');
        $product = $this->createProduct();
        $variant = $product->variants()->create(['weight_grams' => 500, 'price' => 25000]);
        $cart = Cart::create(['user_id' => $buyer->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'variant_weight_grams' => 500,
            'weight_label' => '500 Gram',
            'price_at_add' => 25000,
            'quantity' => 2,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.settings.shipping.update'), ['shipping_fee' => 7500])
            ->assertRedirect();
        $this->actingAs($admin)
            ->get(route('admin.settings.shipping.edit'))
            ->assertOk()
            ->assertSee('7500');

        $this->actingAs($buyer)
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Ongkir tetap')
            ->assertSee('7.500')
            ->assertSee('JNE');

        $this->actingAs($buyer)
            ->post(route('checkout.store'), [
                'shipping_name' => 'Buyer',
                'shipping_phone' => '08123456789',
                'shipping_address' => 'Test address',
                'shipping_city' => 'Majene',
                'shipping_province' => 'Sulawesi Barat',
                'shipping_courier' => 'JNE',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'user_id' => $buyer->id,
            'total_amount' => 57500,
            'shipping_fee' => 7500,
            'shipping_courier' => 'JNE',
        ]);
    }

    public function test_checkout_rejects_cart_quantities_that_exceed_shared_stock(): void
    {
        $buyer = $this->createUser('buyer');
        $product = $this->createProduct(stock: 3);
        $small = $product->variants()->create(['weight_grams' => 250, 'price' => 12000]);
        $large = $product->variants()->create(['weight_grams' => 1000, 'price' => 40000]);
        $cart = Cart::create(['user_id' => $buyer->id]);
        foreach ([$small, $large] as $variant) {
            CartItem::create([
                'cart_id' => $cart->id,
                'product_id' => $product->id,
                'product_variant_id' => $variant->id,
                'variant_weight_grams' => $variant->weight_grams,
                'weight_label' => $variant->weight_label,
                'price_at_add' => $variant->price,
                'quantity' => 2,
            ]);
        }

        $this->actingAs($buyer)
            ->from(route('checkout.index'))
            ->post(route('checkout.store'), [
                'shipping_name' => 'Buyer',
                'shipping_phone' => '08123456789',
                'shipping_address' => 'Test address',
                'shipping_city' => 'Majene',
                'shipping_province' => 'Sulawesi Barat',
                'shipping_courier' => 'JNE',
            ])
            ->assertSessionHasErrors('stock');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 3]);
    }

    public function test_cart_additions_share_stock_across_weight_variants(): void
    {
        $product = $this->createProduct(stock: 5);
        $small = $product->variants()->create(['weight_grams' => 250, 'price' => 12000]);
        $large = $product->variants()->create(['weight_grams' => 1000, 'price' => 40000]);

        $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'variant_id' => $small->id,
            'quantity' => 4,
        ])->assertRedirect();

        $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'variant_id' => $large->id,
            'quantity' => 4,
        ])->assertRedirect();

        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'product_variant_id' => $large->id,
            'quantity' => 1,
        ]);
        $this->assertSame(5, (int) CartItem::where('product_id', $product->id)->sum('quantity'));
    }

    public function test_user_can_save_and_list_favorite_products(): void
    {
        $buyer = $this->createUser('buyer');
        $product = $this->createProduct();
        $product->variants()->create(['weight_grams' => 500, 'price' => 25000]);

        $this->actingAs($buyer)
            ->post(route('products.favorite', $product))
            ->assertRedirect();

        $this->actingAs($buyer)
            ->get(route('favorites.index'))
            ->assertOk()
            ->assertSee($product->name);

        $this->assertDatabaseHas('product_favorites', [
            'user_id' => $buyer->id,
            'product_id' => $product->id,
        ]);

        $this->actingAs($buyer)
            ->post(route('products.favorite', $product))
            ->assertRedirect();
        $this->assertDatabaseMissing('product_favorites', [
            'user_id' => $buyer->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_only_customers_with_delivered_orders_can_review_a_product(): void
    {
        $buyer = $this->createUser('buyer');
        $product = $this->createProduct();
        $order = Order::create([
            'user_id' => $buyer->id,
            'order_number' => 'MDR-REVIEW-001',
            'status' => 'delivered',
            'total_amount' => 25000,
            'shipping_name' => 'Buyer',
            'shipping_phone' => '08123456789',
            'shipping_address' => 'Test address',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_price' => 25000,
            'quantity' => 1,
            'subtotal' => 25000,
        ]);

        $this->actingAs($buyer)
            ->post(route('products.reviews.store', $product), [
                'order_id' => $order->id,
                'rating' => 5,
                'comment' => 'Enak dan segar.',
                'image' => UploadedFile::fake()->image('review.jpg'),
            ])
            ->assertRedirect();

        $review = ProductReview::where('order_id', $order->id)->firstOrFail();
        $this->assertDatabaseHas('product_reviews', [
            'user_id' => $buyer->id,
            'product_id' => $product->id,
            'order_id' => $order->id,
            'rating' => 5,
        ]);
        $this->assertNotNull($review->image);
        Storage::disk('public')->assertExists($review->image);

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('Pembelian terverifikasi')
            ->assertSee('Foto ulasan dari Buyer');
    }

    public function test_catalog_filters_by_price_stock_and_product_details(): void
    {
        $product = $this->createProduct();
        $product->update([
            'ingredients' => 'Ketan dan kelapa',
            'shelf_life' => '14 hari',
        ]);
        $product->variants()->create(['weight_grams' => 250, 'price' => 12000]);
        $product->variants()->create(['weight_grams' => 500, 'price' => 22000]);

        $this->get(route('products.index', [
            'search' => 'kelapa',
            'min_price' => 20000,
            'max_price' => 30000,
            'in_stock' => 1,
        ]))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('22.000');

        $this->get(route('products.index', ['max_price' => 12000]))
            ->assertOk();

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('Ketan dan kelapa')
            ->assertSee('14 hari');
    }

    public function test_reorder_adds_current_matching_variant_to_cart(): void
    {
        $buyer = $this->createUser('buyer');
        $product = $this->createProduct();
        $variant = $product->variants()->create(['weight_grams' => 750, 'price' => 36000]);
        $order = Order::create([
            'user_id' => $buyer->id,
            'order_number' => 'MDR-REORDER-001',
            'status' => 'delivered',
            'total_amount' => 36000,
            'shipping_name' => 'Buyer',
            'shipping_phone' => '08123456789',
            'shipping_address' => 'Test address',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name.' (750 Gram)',
            'product_price' => 36000,
            'quantity' => 2,
            'variant_weight_grams' => 750,
            'subtotal' => 72000,
        ]);

        $this->actingAs($buyer)
            ->post(route('orders.reorder', $order->order_number))
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
            'variant_weight_grams' => 750,
        ]);
    }

    public function test_configured_whatsapp_uses_the_cloud_api_template(): void
    {
        $buyer = $this->createUser('buyer');
        $order = Order::create([
            'user_id' => $buyer->id,
            'order_number' => 'MDR-WA-001',
            'status' => 'pending',
            'total_amount' => 1000,
            'shipping_name' => 'Buyer',
            'shipping_phone' => '08123456789',
            'shipping_address' => 'Test address',
        ]);
        config([
            'services.whatsapp.token' => 'test-token',
            'services.whatsapp.phone_number_id' => '123456',
            'services.whatsapp.api_version' => 'v99.0',
            'services.whatsapp.template' => 'order_update',
        ]);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]], 200)]);

        $failures = app(\App\Services\OrderNotificationService::class)->send($order, 'Pesanan sedang diproses.');

        $this->assertSame([], $failures);
        Http::assertSent(fn ($request) => $request['to'] === '628123456789'
            && $request['type'] === 'template'
            && $request['template']['name'] === 'order_update');
    }

    private function createUser(string $role): User
    {
        static $nextId = 1;

        return User::create([
            'name' => ucfirst($role),
            'email' => $role.$nextId++.'@example.com',
            'password' => 'password',
            'role' => $role === 'admin' ? 'admin' : 'user',
        ]);
    }

    private function createProduct(int $stock = 10): Product
    {
        static $nextId = 1;
        $id = $nextId++;
        $category = Category::create([
            'name' => 'Category '.$id,
            'slug' => 'category-'.$id,
        ]);

        return Product::create([
            'category_id' => $category->id,
            'name' => 'Product '.$id,
            'slug' => 'product-'.$id,
            'price' => 25000,
            'stock' => $stock,
            'is_active' => true,
        ]);
    }
}
