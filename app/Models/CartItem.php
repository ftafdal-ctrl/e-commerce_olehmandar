<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    protected $fillable = [
        'cart_id',
        'product_id',
        'product_variant_id',
        'quantity',
        'weight_option',
        'weight_label',
        'variant_weight_grams',
        'price_at_add',
    ];

    protected $casts = [
        'price_at_add' => 'decimal:2',
        'variant_weight_grams' => 'integer',
    ];

    public function cart()
    {
        return $this->belongsTo(Cart::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function getSubtotalAttribute(): float
    {
        $price = $this->price_at_add ?? $this->product->getPriceForWeight($this->weight_option ?? '500g');
        return $price * $this->quantity;
    }

    public function getWeightLabelAttribute(): string
    {
        return $this->getAttributeFromArray('weight_label')
            ?: ($this->variant?->weight_label ?? ($this->weight_option === '1kg' ? '1 Kg' : '500 Gram'));
    }
}
