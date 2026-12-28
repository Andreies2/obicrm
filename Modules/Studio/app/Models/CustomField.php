<?php

namespace Modules\Studio\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomField extends Model
{
    protected $fillable = [
        'entity_code',
        'code',
        'label',
        'field_type',
        'dictionary_code',
        'target_entity',
        'foreign_field',
        'number_prefix',
        'section_name',
        'column_span',
        'placeholder',
        'tooltip',
        'default_value',
        'is_required',
        'is_readonly',
        'is_system_field',
        'show_in_list',
        'show_in_detail',
        'show_in_filter',
        'show_in_kanban',
        'show_in_mass_update',
        'show_in_portal',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'column_span' => 'integer',
            'is_required' => 'boolean',
            'is_readonly' => 'boolean',
            'is_system_field' => 'boolean',
            'show_in_list' => 'boolean',
            'show_in_detail' => 'boolean',
            'show_in_filter' => 'boolean',
            'show_in_kanban' => 'boolean',
            'show_in_mass_update' => 'boolean',
            'show_in_portal' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(CustomEntity::class, 'entity_code', 'code');
    }

    public function dictionary(): BelongsTo
    {
        return $this->belongsTo(CustomDictionary::class, 'dictionary_code', 'code');
    }
}