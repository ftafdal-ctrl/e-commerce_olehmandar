<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('weight_grams');
            $table->decimal('price', 12, 2);
            $table->timestamps();
            $table->unique(['product_id', 'weight_grams']);
        });

        DB::table('products')->orderBy('id')->chunk(100, function ($products) {
            foreach ($products as $product) {
                $now = now();
                DB::table('product_variants')->insert([
                    [
                        'product_id' => $product->id,
                        'weight_grams' => 500,
                        'price' => $product->price_500g ?? $product->price,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    [
                        'product_id' => $product->id,
                        'weight_grams' => 1000,
                        'price' => $product->price_1kg ?? $product->price * 2,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                ]);
            }
        });

        Schema::table('cart_items', function (Blueprint $table) {
            $table->foreignId('product_variant_id')
                ->nullable()
                ->after('product_id')
                ->constrained('product_variants')
                ->nullOnDelete();
            $table->string('weight_label')->nullable()->after('product_variant_id');
        });
    }

    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_variant_id');
            $table->dropColumn('weight_label');
        });

        Schema::dropIfExists('product_variants');
    }
};
