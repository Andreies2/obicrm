<?php

namespace Modules\Warehouse\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'sku',
        'product_type_id',
        'type',
        'unit',
        'price',
        'purchase_price',
        'min_stock_alert',
        'master_bonus',
        'has_serial_number',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'purchase_price' => 'decimal:2',
            'min_stock_alert' => 'decimal:2',
            'master_bonus' => 'decimal:2',
            'has_serial_number' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            if ($product->product_type_id) {
                $pt = ProductType::find($product->product_type_id);
                if ($pt) {
                    $product->type = $pt->code;
                    $product->has_serial_number = $pt->requires_serial;
                }
            }
        });
    }

    public function productType(): BelongsTo
    {
        return $this->belongsTo(ProductType::class);
    }

    public function balances(): HasMany
    {
        return $this->hasMany(StockBalance::class);
    }

    public function serials(): HasMany
    {
        return $this->hasMany(ProductSerial::class);
    }

    public function getStockSummaryAttribute(): string
    {
        if ($this->productType && ! $this->productType->track_stock) {
            return 'Услуга (без остатка)';
        }

        $rows = $this->balances()->with('warehouse')->where('quantity', '!=', 0)->get();
        if ($rows->isEmpty()) {
            return '0 ' . ($this->unit ?? 'шт');
        }

        return $rows->map(function (StockBalance $b) {
            $whName = $b->warehouse?->name ?? 'Склад';
            $qty = rtrim(rtrim(number_format((float) $b->quantity, 2, '.', ''), '0'), '.');
            return "{$whName}: {$qty}";
        })->implode(' | ');
    }

    public function getTotalStockAttribute(): float
    {
        return (float) $this->balances()->sum('quantity');
    }
}