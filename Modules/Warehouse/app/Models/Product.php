<?php

namespace Modules\Warehouse\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'sku',
        'name',
        'item_type',
        'unit',
        'purchase_price',
        'retail_price',
        'min_stock_alert',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'retail_price' => 'decimal:2',
        ];
    }

    public function serials(): HasMany
    {
        return $this->hasMany(ProductSerial::class);
    }
}