<?php

namespace Modules\Studio\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomEntityRecord extends Model
{
    use SoftDeletes;

    protected $fillable = ['entity_code', 'name', 'custom_attributes', 'created_by_user_id'];

    protected function casts(): array
    {
        return ['custom_attributes' => 'array'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}