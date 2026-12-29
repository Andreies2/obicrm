<?php

namespace Modules\Communications\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StaffChatGroup extends Model
{
    protected $fillable = ['name', 'created_by', 'is_general'];

    protected function casts(): array
    {
        return ['is_general' => 'boolean'];
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'staff_chat_group_user', 'group_id', 'user_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(StaffChatMessage::class, 'group_id');
    }
}