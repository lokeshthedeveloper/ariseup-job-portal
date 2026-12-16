<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PlatformSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'updated_by',
    ];

    public static function getBool(string $key, bool $default = true): bool
    {
        $val = static::getValue($key, $default ? '1' : '0');

        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    public static function getInt(string $key, int $default = 0): int
    {
        return (int) static::getValue($key, (string) $default);
    }

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $row = Cache::remember("platform_setting:{$key}", now()->addHours(6), function () use ($key) {
            return static::query()->where('key', $key)->value('value');
        });

        return $row !== null ? (string) $row : $default;
    }

    public static function setValue(string $key, mixed $value, string $type = 'string', string $group = 'general', ?int $updatedBy = null): self
    {
        $stored = is_bool($value) ? ($value ? '1' : '0') : (string) $value;

        $setting = static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $stored,
                'type' => $type,
                'group' => $group,
                'updated_by' => $updatedBy,
            ]
        );

        Cache::forget("platform_setting:{$key}");

        return $setting;
    }
}
