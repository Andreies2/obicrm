<?php

namespace Modules\Telematics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Counterparties\Models\Company;

class GlonasssoftClient extends Model
{
    protected $fillable = [
        'company_id',
        'agent_id',
        'parent_id',
        'name',
        'full_name',
        'inn',
        'kpp',
        'email',
        'director',
        'address',
        'glonasssoft_login',
        'glonasssoft_password',
        'users_list',
        'vehicles_count',
        'recycled_vehicles_count',
        'balance',
        'deferment_days',
        'is_blocked',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'users_list' => 'array',
            'vehicles_count' => 'integer',
            'recycled_vehicles_count' => 'integer',
            'balance' => 'decimal:2',
            'deferment_days' => 'integer',
            'is_blocked' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}