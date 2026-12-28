<?php

namespace Modules\Billing\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Counterparties\Models\Company;
use Modules\Fleet\Models\Vehicle;

class VehicleSubscription extends Model
{
    protected $fillable = ['company_id', 'vehicle_id', 'tariff_id', 'status', 'custom_price', 'started_at'];

    protected function casts(): array
    {
        return [
            'custom_price' => 'decimal:2',
            'started_at' => 'date',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function tariff(): BelongsTo
    {
        return $this->belongsTo(Tariff::class);
    }
}