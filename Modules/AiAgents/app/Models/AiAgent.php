<?php

namespace Modules\AiAgents\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiAgent extends Model
{
    protected $fillable = [
        'name',
        'code',
        'provider',
        'model_name',
        'temperature',
        'api_url',
        'gigachat_client_id',
        'gigachat_scope',
        'credentials',
        'verify_ssl',
        'ca_cert_path',
        'folder_id',
        'yandex_api_key',
        'mcp_endpoint',
        'mcp_api_token',
        'system_prompt',
        'description',
        'is_active',
        'fallback_enabled',
        'fallback_provider',
        'fallback_model',
        'connection_status',
        'last_checked_at',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'verify_ssl' => 'boolean',
            'fallback_enabled' => 'boolean',
            'temperature' => 'float',
            'last_checked_at' => 'datetime',
            'credentials' => 'encrypted',
            'yandex_api_key' => 'encrypted',
            'mcp_api_token' => 'encrypted',
        ];
    }

    public function knowledgeEntries(): HasMany
    {
        return $this->hasMany(AiKnowledgeEntry::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AiDialogLog::class);
    }
}