<?php

namespace Modules\AiAgents\Models;

use Illuminate\Database\Eloquent\Model;

class McpEndpoint extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'allowed_tools',
        'require_auth',
        'is_active',
        'requests_count',
        'last_called_at',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'allowed_tools' => 'array',
            'require_auth' => 'boolean',
            'is_active' => 'boolean',
            'last_called_at' => 'datetime',
        ];
    }

    public function getFullUrlAttribute(): string
    {
        return url("/api/v1/Mcp/{$this->slug}");
    }
}