<?php

namespace Modules\Fleet\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Counterparties\Models\Company;

class DriverCard extends Model
{
    protected $fillable = [
        'company_id',
        'card_number',
        'card_type',
        'driver_full_name',
        'driver_birth_date',
        'driver_license_number',
        'issued_at',
        'expires_at',
        'last_read_at',
        'reader_name',
        'ddd_file_path',
        'total_km',
        'violations_count',
        'violations',
        'activity_chart',
        'vehicles_used',
        'raw_metadata',
    ];

    protected function casts(): array
    {
        return [
            'driver_birth_date' => 'date',
            'issued_at' => 'date',
            'expires_at' => 'date',
            'last_read_at' => 'datetime',
            'total_km' => 'integer',
            'violations_count' => 'integer',
            'violations' => 'array',
            'activity_chart' => 'array',
            'vehicles_used' => 'array',
            'raw_metadata' => 'array',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}