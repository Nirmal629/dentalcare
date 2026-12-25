<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['organization_id', 'sku', 'name', 'description', 'price_paise', 'stock_quantity', 'low_stock_threshold', 'is_available'];

    protected function casts(): array
    {
        return ['is_available' => 'boolean', 'stock_quantity' => 'integer', 'low_stock_threshold' => 'integer'];
    }
}
