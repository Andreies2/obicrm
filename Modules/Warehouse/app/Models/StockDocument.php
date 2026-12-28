<?php

namespace Modules\Warehouse\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StockDocument extends Model
{
    protected $fillable = [
        'number',
        'type',
        'from_warehouse_id',
        'to_warehouse_id',
        'order_id',
        'status',
        'posted_by_user_id',
        'posted_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'posted_at' => 'datetime',
        ];
    }

    public function fromWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'from_warehouse_id');
    }

    public function toWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockDocumentItem::class);
    }

    public function post(): void
    {
        if ($this->status === 'posted') {
            return;
        }

        DB::transaction(function () {
            foreach ($this->items()->with('serial')->get() as $item) {
                if (! $item->serial) {
                    continue;
                }

                if ($this->type === 'receipt' || $this->type === 'transfer') {
                    $item->serial->update([
                        'warehouse_id' => $this->to_warehouse_id,
                        'status' => 'in_stock',
                    ]);
                } elseif ($this->type === 'write_off') {
                    $item->serial->update([
                        'warehouse_id' => null,
                        'status' => 'installed',
                    ]);
                }
            }

            $this->update([
                'status' => 'posted',
                'posted_by_user_id' => Auth::id(),
                'posted_at' => now(),
            ]);
        });
    }
}