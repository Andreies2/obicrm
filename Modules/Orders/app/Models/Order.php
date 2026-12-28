<?php

namespace Modules\Orders\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Modules\Counterparties\Models\Company;
use Modules\Fleet\Models\Vehicle;

class Order extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'number',
        'company_id',
        'vehicle_id',
        'created_by_user_id',
        'assigned_user_id',
        'source',
        'status',
        'payment_status',
        'planned_at',
        'completed_at',
        'total_amount',
        'master_bonus_amount',
        'custom_attributes',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'planned_at' => 'datetime',
            'completed_at' => 'datetime',
            'total_amount' => 'decimal:2',
            'master_bonus_amount' => 'decimal:2',
            'custom_attributes' => 'array',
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

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(OrderLog::class);
    }

    public function recalculateTotals(bool $markCompleted = false): void
    {
        DB::transaction(function () use ($markCompleted) {
            $totalAmount = 0;
            $totalBonus = 0;

            foreach ($this->items()->with(['product', 'serial'])->get() as $item) {
                $lineTotal = round((float) $item->quantity * (float) $item->unit_price, 2);
                $bonus = 0;

                if ($this->assigned_user_id) {
                    $rule = UserServiceBonus::where('user_id', $this->assigned_user_id)
                        ->where('product_id', $item->product_id)
                        ->first()
                        ?? UserServiceBonus::where('user_id', $this->assigned_user_id)
                            ->whereNull('product_id')
                            ->first();

                    if ($rule) {
                        $bonus = $rule->bonus_type === 'percent'
                            ? round($lineTotal * ((float) $rule->bonus_value / 100), 2)
                            : round((float) $rule->bonus_value * (float) $item->quantity, 2);
                    }
                }

                $item->update([
                    'total_price' => $lineTotal,
                    'calculated_bonus' => $bonus,
                ]);

                $totalAmount += $lineTotal;
                $totalBonus += $bonus;

                if ($markCompleted && $item->serial) {
                    $item->serial->update([
                        'warehouse_id' => null,
                        'company_id' => $this->company_id,
                        'vehicle_id' => $this->vehicle_id,
                        'status' => 'installed',
                    ]);
                }
            }

            $updates = [
                'total_amount' => $totalAmount,
                'master_bonus_amount' => $totalBonus,
            ];

            if ($markCompleted) {
                $updates['status'] = 'completed';
                $updates['completed_at'] = now();
            }

            $this->update($updates);
        });
    }
}