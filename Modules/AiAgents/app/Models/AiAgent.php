<?php

namespace Modules\AiAgents\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiAgent extends Model
{
    protected $fillable = [
        'name',
        'provider',
        'model_name',
        'api_url',
        'credentials',
        'folder_id',
        'mcp_endpoint',
        'system_prompt',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'credentials' => 'encrypted',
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