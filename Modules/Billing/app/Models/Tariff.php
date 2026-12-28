<?php

namespace Modules\Billing\Models;

use Illuminate\Database\Eloquent\Model;

class Tariff extends Model
{
    protected $fillable = ['name', 'monthly_price', 'billing_mode', 'description'];

    protected function casts(): array
    {
        return ['monthly_price' => 'decimal:2'];
    }
}