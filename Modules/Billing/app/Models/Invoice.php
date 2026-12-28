<?php

namespace Modules\Billing\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Modules\Counterparties\Models\Company;
use Modules\Counterparties\Models\OwnCompany;
use Modules\Orders\Models\Order;

class Invoice extends Model
{
    protected $fillable = [
        'number',
        'issued_at',
        'due_at',
        'own_company_id',
        'company_id',
        'order_id',
        'status',
        'subtotal',
        'vat_amount',
        'total_amount',
        'payment_proof_path',
        'paid_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'due_at' => 'date',
            'paid_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function ownCompany(): BelongsTo
    {
        return $this->belongsTo(OwnCompany::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function recalculateTotals(): void
    {
        $total = 0;
        foreach ($this->items()->get() as $item) {
            $line = round((float) $item->quantity * (float) $item->price, 2);
            $item->update(['total' => $line]);
            $total += $line;
        }

        $vatRate = match ($this->ownCompany?->tax_system) {
            'osno_20' => 20 / 120,
            'osno_5' => 5 / 105,
            'osno_7' => 7 / 107,
            default => 0,
        };

        $vat = round($total * $vatRate, 2);
        $this->update([
            'subtotal' => round($total - $vat, 2),
            'vat_amount' => $vat,
            'total_amount' => $total,
        ]);
    }

    public function markAsPaid(): void
    {
        DB::transaction(function () {
            $this->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            if ($this->order) {
                $this->order->update(['payment_status' => 'paid']);
            }

            if ($this->company) {
                $this->company->increment('balance', (float) $this->total_amount);
                VehicleSubscription::where('company_id', $this->company_id)
                    ->where('status', 'blocked')
                    ->update(['status' => 'active']);
            }
        });
    }
}