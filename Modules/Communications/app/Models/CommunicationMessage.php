<?php

namespace Modules\Communications\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Counterparties\Models\Company;
use Modules\Orders\Models\Order;

class CommunicationMessage extends Model
{
    protected $fillable = [
        'channel_id',
        'company_id',
        'order_id',
        'direction',
        'external_chat_id',
        'sender_name',
        'subject',
        'body',
    ];

    public function channel(): BelongsTo
    {
        return $this->belongsTo(CommunicationChannel::class, 'channel_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}