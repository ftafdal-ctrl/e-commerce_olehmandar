<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ProductVariantsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_product_page_displays_configured_weight_and_price_options(): void
    {
        $product = $this->createProduct();
        $product->variants()->createMany([
            ['weight_grams' => 250, 'price' => 12000],
            ['weight_grams' => 1500, 'price' => 60000],
        ]);

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('250 Gram')
            ->assertSee('1,5 Kg')
            ->assertSee('Rp 12.000')
            ->assertSee('Rp 60.000');
    }

    public function test_cart_saves_the_selected_variant_weight_and_price(): void
    {
        $product = $this->createProduct();
        $variant = $product->variants()->create([
            'weight_grams' => 250,
            'price' => 12000,
        ]);

        $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertRedirect();

        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'weight_label' => '250 Gram',
            'price_at_add' => 12000,
            'quantity' => 2,
        ]);
    }

    public function test_cart_rejects_a_variant_from_another_product(): void
    {
        $product = $this->createProduct('First Product');
        $otherProduct = $this->createProduct('Other Product');
        $variant = $otherProduct->variants()->create([
            'weight_grams' => 500,
            'price' => 20000,
        ]);

        $this->from(route('products.show', $product->slug))
            ->post(route('cart.store'), [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertSessionHasErrors('variant_id');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_admin_can_save_multiple_weight_and_price_variants(): void
    {
        $category = Category::create([
            'name' => 'Admin Category',
            'slug' => 'admin-category',
        ]);
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin-variants@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'category_id' => $category->id,
                'name' => 'Flexible Product',
                'ingredients' => 'Ketan dan gula aren',
                'shelf_life' => '14 hari',
                'storage_instructions' => 'Simpan di tempat sejuk',
                'stock' => 5,
                'variants' => [
                    ['weight_grams' => 1000, 'price' => 40000],
                    ['weight_grams' => 250, 'price' => 12000],
                    ['weight_grams' => 500, 'price' => 22000],
                ],
            ])
            ->assertRedirect(route('admin.products.index'));

        $product = Product::where('name', 'Flexible Product')->firstOrFail();
        $this->assertSame('12000.00', $product->price);
        $this->assertSame('Ketan dan gula aren', $product->ingredients);
        $this->assertSame('14 hari', $product->shelf_life);
        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Varian Berat dan Harga')
            ->assertSee('value="250"', false)
            ->assertSee('value="1000"', false);

        $this->assertDatabaseHas('product_variants', [
            'product_id' => $product->id,
            'weight_grams' => 1000,
            'price' => 40000,
        ]);
        $this->assertDatabaseCount('product_variants', 3);
    }

    public function test_checkout_keeps_the_selected_variant_in_the_order(): void
    {
        $user = User::create([
            'name' => 'Buyer',
            'email' => 'buyer-variants@example.com',
            'password' => 'password',
            'role' => 'user',
        ]);
        $product = $this->createProduct();
        $variant = $product->variants()->create([
            'weight_grams' => 750,
            'price' => 36000,
        ]);
        $cart = Cart::create(['user_id' => $user->id]);
        CartItem::create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
            'weight_label' => $variant->weight_label,
            'price_at_add' => $variant->price,
        ]);

        $this->actingAs($user)
            ->post(route('checkout.store'), [
                'shipping_name' => 'Buyer',
                'shipping_phone' => '08123456789',
                'shipping_address' => 'Test address',
                'shipping_city' => 'Majene',
                'shipping_province' => 'Sulawesi Barat',
                'shipping_courier' => 'JNE',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('order_items', [
            'product_name' => 'Test Product (750 Gram)',
            'product_price' => 36000,
            'quantity' => 2,
            'subtotal' => 72000,
        ]);
    }

    private function createProduct(string $name = 'Test Product'): Product
    {
        $category = Category::create([
            'name' => 'Test Category',
            'slug' => 'test-category-'.strtolower(str_replace(' ', '-', $name)),
        ]);

        return Product::create([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)),
            'price' => 12000,
            'stock' => 10,
            'is_active' => true,
        ]);
    }
}
