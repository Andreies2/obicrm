<?php

namespace Modules\Communications\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffChatMessage extends Model
{
    protected $fillable = [
        'sender_id',
        'recipient_id',
        'group_id',
        'body',
        'attachment_path',
        'attachment_name',
        'attachment_type',
        'read_at',
    ];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(StaffChatGroup::class, 'group_id');
    }
}