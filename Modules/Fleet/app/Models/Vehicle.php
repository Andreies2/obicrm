<?php

namespace Modules\Fleet\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Counterparties\Models\Company;

class Vehicle extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'company_id',
        'plate_number',
        'brand',
        'model',
        'vin',
        'year',
        'garage_number',
        'telematics_provider',
        'telematics_object_id',
        'tracker_imei',
        'sim_number',
        'last_lat',
        'last_lng',
        'last_speed',
        'ignition_on',
        'fuel_level',
        'last_seen_at',
        'status',
        'custom_attributes',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'last_lat' => 'float',
            'last_lng' => 'float',
            'ignition_on' => 'boolean',
            'fuel_level' => 'float',
            'last_seen_at' => 'datetime',
            'custom_attributes' => 'array',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function getDisplayNameAttribute(): string
    {
        return trim("{$this->plate_number} ({$this->brand} {$this->model})");
    }
}