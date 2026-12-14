<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    protected $fillable = ['weight_grams', 'price'];

    protected $casts = [
        'weight_grams' => 'integer',
        'price' => 'decimal:2',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function getWeightLabelAttribute(): string
    {
        if ($this->weight_grams % 1000 === 0) {
            return number_format($this->weight_grams / 1000, 0, ',', '.').' Kg';
        }

        if ($this->weight_grams > 1000) {
            $kilograms = rtrim(rtrim(number_format($this->weight_grams / 1000, 3, '.', ''), '0'), '.');

            return str_replace('.', ',', $kilograms).' Kg';
        }

        return number_format($this->weight_grams, 0, ',', '.').' Gram';
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp '.number_format($this->price, 0, ',', '.');
    }
}
