<?php

namespace Modules\Counterparties\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contract extends Model
{
    protected $fillable = [
        'company_id',
        'number',
        'signed_at',
        'valid_until',
        'status',
        'file_path',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'signed_at' => 'date',
            'valid_until' => 'date',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}