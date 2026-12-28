<?php

namespace Modules\Analytics\Models;

use Illuminate\Database\Eloquent\Model;

class DashboardWidget extends Model
{
    protected $fillable = [
        'title',
        'widget_type',
        'metric_source',
        'color',
        'column_span',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'column_span' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}