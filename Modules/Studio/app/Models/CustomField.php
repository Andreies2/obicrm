 'boolean',
            'show_in_list' => 'boolean',
            'show_in_detail' => 'boolean',
            'show_in_portal' => 'boolean',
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