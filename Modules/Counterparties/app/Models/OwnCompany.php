<?php

namespace Modules\Counterparties\Models;

use Illuminate\Database\Eloquent\Model;

class OwnCompany extends Model
{
    protected $fillable = [
        'name',
        'full_name',
        'inn',
        'kpp',
        'ogrn',
        'legal_address',
        'bank_name',
        'bik',
        'checking_account',
        'correspondent_account',
        'tax_system',
        'director_name',
        'accountant_name',
        'stamp_path',
        'signature_path',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }
}