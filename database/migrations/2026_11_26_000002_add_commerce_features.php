<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->text('ingredients')->nullable();
            $table->string('shelf_life')->nullable();
            $table->text('storage_instructions')->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('shipping_fee', 12, 2)->default(0);
            $table->string('shipping_courier')->nullable();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedInteger('variant_weight_grams')->nullable();
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->unsignedInteger('variant_weight_grams')->nullable();
        });

        DB::table('cart_items')
            ->whereNotNull('product_variant_id')
            ->update([
                'variant_weight_grams' => DB::raw(
                    '(SELECT weight_grams FROM product_variants WHERE product_variants.id = cart_items.product_variant_id)'
                ),
            ]);

        DB::table('cart_items')
            ->whereNull('product_variant_id')
            ->update([
                'product_variant_id' => DB::raw(
                    "(SELECT id FROM product_variants WHERE product_variants.product_id = cart_items.product_id AND product_variants.weight_grams = CASE WHEN cart_items.weight_option = '1kg' THEN 1000 ELSE 500 END LIMIT 1)"
                ),
                'weight_label' => DB::raw(
                    "CASE WHEN weight_option = '1kg' THEN '1 Kg' ELSE '500 Gram' END"
                ),
                'variant_weight_grams' => DB::raw(
                    "CASE WHEN weight_option = '1kg' THEN 1000 ELSE 500 END"
                ),
            ]);

        DB::table('order_items')
            ->whereNull('variant_weight_grams')
            ->update([
                'variant_weight_grams' => DB::raw(
                    "(SELECT weight_grams FROM product_variants WHERE product_variants.product_id = order_items.product_id AND product_variants.weight_grams = CASE WHEN order_items.weight_option = '1kg' OR order_items.product_name LIKE '%(1 Kg)' THEN 1000 ELSE 500 END LIMIT 1)"
                ),
            ]);

        Schema::create('store_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('shipping_fee', 12, 2)->default(0);
            $table->timestamps();
        });

        DB::table('store_settings')->insert([
            'id' => 1,
            'shipping_fee' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::create('product_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'order_id']);
        });

        Schema::create('product_favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['product_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_favorites');
        Schema::dropIfExists('product_reviews');
        Schema::dropIfExists('store_settings');

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('variant_weight_grams');
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropColumn('variant_weight_grams');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['shipping_fee', 'shipping_courier']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['ingredients', 'shelf_life', 'storage_instructions']);
        });
    }
};
