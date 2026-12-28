<?php

namespace Modules\Telematics\Models;

use Illuminate\Database\Eloquent\Model;

class TelematicsAccount extends Model
{
    protected $fillable = [
        'name',
        'driver',
        'server_url',
        'login',
        'password',
        'api_token',
        'poll_interval_minutes',
        'auto_create_vehicles',
        'is_active',
        'last_sync_at',
        'last_sync_status',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'auto_create_vehicles' => 'boolean',
            'poll_interval_minutes' => 'integer',
            'last_sync_at' => 'datetime',
        ];
    }
}