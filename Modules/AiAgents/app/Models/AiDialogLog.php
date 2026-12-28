<?php

namespace Modules\AiAgents\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiDialogLog extends Model
{
    protected $fillable = [
        'ai_agent_id',
        'user_id',
        'channel',
        'user_message',
        'assistant_reply',
        'tokens_used',
        'status',
        'error_message',
    ];

    public function agent(): BelongsTo
    {
        return $this->belongsTo(AiAgent::class, 'ai_agent_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}