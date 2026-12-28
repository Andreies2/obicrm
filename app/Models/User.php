<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Illuminate\Support\Facades\Storage;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasAvatar
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'email', 'avatar_url', 'position', 'phone', 'telegram',
        'password',
        'user_type',
        'company_id',
        'warehouse_id',
        'max_chat_id',
        'telegram_chat_id',
        'vk_user_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function teams(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(\App\Models\Team::class, 'team_user');
    }

    public function getFilamentAvatarUrl(): ?string
    {
        if (filled($this->avatar_url)) {
            return str_starts_with($this->avatar_url, 'http')
                ? $this->avatar_url
                : Storage::url($this->avatar_url);
        }

        return null;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'admin') {
            return $this->user_type === 'staff' || $this->hasRole('super_admin');
        }

        if ($panel->getId() === 'portal') {
            return $this->user_type === 'client' || $this->hasRole('super_admin');
        }

        return false;
    }
}
