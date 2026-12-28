<?php

namespace Modules\Billing\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Counterparties\Models\Company;

class GlonasssoftSubscription extends Model
{
    protected $fillable = [
        'company_id',
        'glonasssoft_agent_id',
        'own_vehicles_count',
        'incoming_retrans_count',
        'outgoing_retrans_count',
        'recycled_vehicles_count',
        'base_rate',
        'incoming_retrans_rate',
        'outgoing_retrans_rate',
        'monthly_total',
        'glonasssoft_balance',
        'is_active',
        'last_synced_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'own_vehicles_count' => 'integer',
            'incoming_retrans_count' => 'integer',
            'outgoing_retrans_count' => 'integer',
            'recycled_vehicles_count' => 'integer',
            'base_rate' => 'decimal:2',
            'incoming_retrans_rate' => 'decimal:2',
            'outgoing_retrans_rate' => 'decimal:2',
            'monthly_total' => 'decimal:2',
            'glonasssoft_balance' => 'decimal:2',
            'is_active' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $sub): void {
            $ownSum = max(0, (int) $sub->own_vehicles_count) * (float) $sub->base_rate;
            $inSum = max(0, (int) $sub->incoming_retrans_count) * (float) $sub->incoming_retrans_rate;
            $outSum = max(0, (int) $sub->outgoing_retrans_count) * (float) $sub->outgoing_retrans_rate;
            $sub->monthly_total = round($ownSum + $inSum + $outSum, 2);
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}