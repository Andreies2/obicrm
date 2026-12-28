<?php

namespace Modules\Counterparties\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'full_name',
        'type',
        'inn',
        'kpp',
        'ogrn',
        'legal_address',
        'actual_address',
        'bank_name',
        'bik',
        'checking_account',
        'correspondent_account',
        'phone',
        'email',
        'director_name',
        'balance',
        'credit_limit',
        'manager_id',
        'custom_attributes',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
            'credit_limit' => 'decimal:2',
            'custom_attributes' => 'array',
        ];
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }
}