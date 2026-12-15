<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Site-wide settings edited in the admin panel (Admin → Site settings), e.g. the Google Analytics ID.
 */
class SiteSetting extends Model
{
    private const CACHE_KEY = 'site_settings';

    protected $fillable = ['key', 'value'];

    /** Read on every page, so cached; set() clears the cache. */
    public static function get(string $key): ?string
    {
        $all = Cache::rememberForever(self::CACHE_KEY, fn () => static::pluck('value', 'key')->all());

        return ($all[$key] ?? null) ?: null;
    }

    public static function set(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget(self::CACHE_KEY);
    }
}
