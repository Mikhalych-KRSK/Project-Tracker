<?php

declare(strict_types=1);

namespace App\Services\Cache;

use Illuminate\Support\Facades\Cache;

class StatisticsCacheService
{
    private const CACHE_KEY = 'statistics:total';

    private const CACHE_TTL = 3600;

    public function get(callable $callback)
    {
        if ($this->supportsTags()) {
            return Cache::tags(['statistics'])->remember('total', self::CACHE_TTL, $callback);
        }

        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, $callback);
    }

    public function invalidate(): void
    {
        if ($this->supportsTags()) {
            Cache::tags(['statistics'])->flush();
        } else {
            Cache::forget(self::CACHE_KEY);
        }
    }

    private function supportsTags(): bool
    {
        $driver = config('cache.default');

        return in_array($driver, ['redis', 'memcached', 'dynamodb']);
    }
}
