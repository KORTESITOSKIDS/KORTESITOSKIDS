<?php

namespace App\Support\Cache;

use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class QueryCache
{
    public const SERVICES = 'services';

    public const CATEGORIES = 'categories';

    public function remember(string $group, string $key, Closure $query, ?int $ttl = null): array
    {
        $version = $this->version($group);
        if ($version === null) {
            return $query();
        }

        $cacheKey = "queries:v2:{$group}:{$version}:{$key}";

        try {
            $cache = $this->store();
            $cached = $cache->get($cacheKey);
            if ($cached !== null) {
                return $cached;
            }

            $lock = $cache->lock($cacheKey.':lock', config('cache.query_lock_seconds'));
            $lock->block(config('cache.query_lock_wait'));
        } catch (LockTimeoutException) {
            return $query();
        } catch (Throwable $exception) {
            report($exception);

            return $query();
        }

        try {
            return $this->rememberLocked($cache, $cacheKey, $query, $ttl ?? config('cache.query_ttl'));
        } finally {
            try {
                $lock->release();
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    public function invalidate(string $group): void
    {
        // Persist the version in the same transaction as the business change.
        if (! Cache::store('query_versions')->forever($this->versionKey($group), (string) Str::uuid())) {
            throw new RuntimeException('Unable to invalidate cached queries.');
        }
    }

    private function rememberLocked(Repository $cache, string $key, Closure $query, int $ttl): array
    {
        try {
            $cached = $cache->get($key);
        } catch (Throwable $exception) {
            report($exception);

            return $query();
        }

        if ($cached !== null) {
            return $cached;
        }

        $result = $query();

        try {
            $cache->put($key, $result, $ttl);
        } catch (Throwable $exception) {
            report($exception);
        }

        return $result;
    }

    private function version(string $group): ?string
    {
        $cache = Cache::store('query_versions');
        $key = $this->versionKey($group);
        $version = $cache->get($key);

        if ($version !== null) {
            return $version;
        }

        $version = (string) Str::uuid();

        return $cache->add($key, $version, now()->addYears(10)) ? $version : $cache->get($key);
    }

    private function versionKey(string $group): string
    {
        return "queries:v2:{$group}:version";
    }

    private function store(): Repository
    {
        return Cache::store(config('cache.query_store'));
    }
}
