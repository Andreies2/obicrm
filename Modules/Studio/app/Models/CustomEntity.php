<?php

namespace Modules\Studio\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomEntity extends Model
{
    protected $fillable = [
        'code',
        'entity_type',
        'label_singular',
        'label_plural',
        'icon',
        'is_system',
        'show_in_menu',
        'show_in_portal',
        'api_enabled',
        'has_stream',
        'default_sort_field',
        'default_sort_direction',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'show_in_menu' => 'boolean',
            'show_in_portal' => 'boolean',
            'api_enabled' => 'boolean',
            'has_stream' => 'boolean',
        ];
    }

    public function fields(): HasMany
    {
        return $this->hasMany(CustomField::class, 'entity_code', 'code')->orderBy('sort_order');
    }

    public function records(): HasMany
    {
        return $this->hasMany(CustomEntityRecord::class, 'entity_code', 'code');
    }
}