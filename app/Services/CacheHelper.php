<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class CacheHelper
{
    /**
     * Store a cache key in a registry to clear later.
     */
    public static function registerKey(string $registryKey, string $cacheKey): void
    {
        $keys = Cache::get($registryKey, []);
        if (! in_array($cacheKey, $keys)) {
            $keys[] = $cacheKey;
            Cache::forever($registryKey, $keys);
        }
    }

    /**
     * Clear all registered cache keys under a registry key.
     */
    public static function clearKeys(string $registryKey): void
    {
        $keys = Cache::get($registryKey, []);
        foreach ($keys as $key) {
            Cache::forget($key);
        }
        Cache::forget($registryKey);
    }
}
