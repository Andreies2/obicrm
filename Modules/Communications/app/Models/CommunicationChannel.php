<?php

namespace Modules\Communications\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunicationChannel extends Model
{
    protected $fillable = [
        'name',
        'driver',
        'bot_token',
        'secret_token',
        'smtp_host',
        'smtp_port',
        'imap_host',
        'email_login',
        'email_password',
        'auto_create_order',
        'ai_auto_reply',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'bot_token' => 'encrypted',
            'email_password' => 'encrypted',
            'auto_create_order' => 'boolean',
            'ai_auto_reply' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CommunicationMessage::class, 'channel_id');
    }

    public function getWebhookUrlAttribute(): string
    {
        return match ($this->driver) {
            'telegram' => url("/api/v1/webhooks/telegram/{$this->id}"),
            'max' => url("/api/v1/webhooks/max/{$this->id}"),
            'vk' => url("/api/v1/webhooks/vk/{$this->id}"),
            default => 'IMAP / SMTP (без вебхука)',
        };
    }
}