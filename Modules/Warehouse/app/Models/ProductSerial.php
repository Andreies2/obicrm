<?php

namespace Modules\Warehouse\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Counterparties\Models\Company;
use Modules\Fleet\Models\Vehicle;

class ProductSerial extends Model
{
    protected $fillable = [
        'product_id',
        'serial_number',
        'warehouse_id',
        'company_id',
        'vehicle_id',
        'status',
        'calibration_due_at',
        'skzi_expires_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'calibration_due_at' => 'date',
            'skzi_expires_at' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}