<?php

namespace Modules\Studio\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomField extends Model
{
    protected $fillable = [
        'entity_code', 'code', 'label', 'field_type', 'dictionary_code',
        'target_entity', 'default_value', 'placeholder', 'tooltip',
        'section_name', 'column_span', 'is_required', 'is_readonly',
        'is_searchable', 'show_in_list', 'show_in_detail', 'show_in_portal',
        'visibility_rules', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'is_readonly' => 'boolean',
            'is_searchable' => 'boolean',
            'show_in_list' => 'boolean',
            'show_in_detail' => 'boolean',
            'show_in_portal' => 'boolean',
            'column_span' => 'integer',
            'visibility_rules' => 'array',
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