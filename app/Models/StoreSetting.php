<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    protected $fillable = ['shipping_fee'];

    protected $casts = ['shipping_fee' => 'decimal:2'];

    public static function current(): self
    {
        return static::firstOrCreate(['id' => 1], ['shipping_fee' => 0]);
    }
}
