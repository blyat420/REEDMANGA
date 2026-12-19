<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Key/value site settings with a request-safe cache.
 * Known keys and their defaults live in config/reed.php (settings.defaults).
 */
class SiteSetting extends Model
{
    protected $fillable = ['key', 'value'];

    private const CACHE_KEY = 'reed.site_settings';

    public static function allValues(): array
    {
        $defaults = config('reed.settings.defaults', []);

        try {
            $stored = Cache::rememberForever(self::CACHE_KEY, function () {
                return Schema::hasTable('site_settings') ? static::query()->pluck('value', 'key')->all() : [];
            });
        } catch (\Throwable $e) {
            $stored = [];
        }

        return array_merge($defaults, array_intersect_key($stored, $defaults));
    }

    public static function get(string $key, $default = null)
    {
        $all = static::allValues();

        return array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '' ? $all[$key] : $default;
    }

    public static function bool(string $key): bool
    {
        return in_array((string) static::get($key, '0'), ['1', 'true', 'on'], true);
    }

    public static function put(array $values): void
    {
        $known = array_keys(config('reed.settings.defaults', []));
        foreach ($values as $key => $value) {
            if (in_array($key, $known, true)) {
                static::updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
            }
        }
        Cache::forget(self::CACHE_KEY);
    }
}
