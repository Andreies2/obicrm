<?php

namespace Modules\Core\Models;

use Filament\Support\Colors\Color;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SystemSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        try {
            if (! Schema::hasTable('system_settings')) {
                return $default;
            }

            return Cache::remember("sys_setting_{$key}", 3600, function () use ($key, $default) {
                $val = static::where('key', $key)->value('value');
                return $val !== null ? $val : $default;
            });
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function setValue(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget("sys_setting_{$key}");
    }

    public static function getThemeColor(): array
    {
        return match (static::getValue('theme_color', 'blue')) {
            'emerald' => Color::Emerald,
            'indigo' => Color::Indigo,
            'amber' => Color::Amber,
            'rose' => Color::Rose,
            'violet' => Color::Violet,
            'cyan' => Color::Cyan,
            default => Color::Blue,
        };
    }
}