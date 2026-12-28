<?php

namespace Modules\Warehouse\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductType extends Model
{
    protected $fillable = [
        'name',
        'code',
        'badge_color',
        'track_stock',
        'requires_serial',
        'has_expiration',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'track_stock' => 'boolean',
            'requires_serial' => 'boolean',
            'has_expiration' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}