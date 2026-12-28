<?php

namespace Modules\Telematics\Models;

use Illuminate\Database\Eloquent\Model;

class TelematicsAccount extends Model
{
    protected $fillable = [
        'name',
        'provider',
        'api_url',
        'login',
        'password_or_token',
        'is_active',
        'last_synced_at',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_synced_at' => 'datetime',
            'password_or_token' => 'encrypted',
        ];
    }
}