<?php

namespace Modules\Orders\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Warehouse\Models\Product;

class UserServiceBonus extends Model
{
    protected $fillable = ['user_id', 'product_id', 'bonus_type', 'bonus_value'];

    protected function casts(): array
    {
        return ['bonus_value' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}