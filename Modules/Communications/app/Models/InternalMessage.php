<?php

namespace Modules\Communications\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Orders\Models\Order;

class InternalMessage extends Model
{
    protected $fillable = [
        'sender_id',
        'recipient_id',
        'order_id',
        'body',
        'attachment_path',
        'attachment_name',
        'attachment_mime',
        'reactions',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'reactions' => 'array',
        ];
    }

    public function isImage(): bool
    {
        return is_string($this->attachment_mime) && str_starts_with($this->attachment_mime, 'image/');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}