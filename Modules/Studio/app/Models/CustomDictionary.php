<?php

namespace Modules\Studio\Models;

use Illuminate\Database\Eloquent\Model;

class CustomDictionary extends Model
{
    protected $fillable = ['code', 'name', 'items'];

    protected function casts(): array
    {
        return ['items' => 'array'];
    }

    public function getOptionsArray(): array
    {
        $options = [];
        foreach ($this->items ?? [] as $row) {
            if (! empty($row['key'])) {
                $options[$row['key']] = $row['label'] ?? $row['key'];
            }
        }
        return $options;
    }
}