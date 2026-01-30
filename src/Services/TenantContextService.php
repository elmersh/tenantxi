<?php

namespace Tenantxi\Services;

use Illuminate\Support\Facades\Cache;
use Tenantxi\Models\Contracts\TenantContract;

class TenantContextService
{
    public function cache(?string $key = null): mixed
    {
        $tenantCache = app('cache.tenant');

        if ($key === null) {
            return $tenantCache;
        }

        return $tenantCache->get($key);
    }

    public function storage(): mixed
    {
        return app('filesystem.tenant');
    }

    public function cacheRemember(string $key, $ttl, callable $callback): mixed
    {
        return $this->cache()->remember($key, $ttl, $callback);
    }

    public function cacheForget(string $key): bool
    {
        return $this->cache()->forget($key);
    }

    public function cacheFlush(): bool
    {
        $tenant = tenantxi()->current();

        if (!$tenant) {
            return false;
        }

        $useTags = config('tenantxi.cache.use_tags', true);
        $store = config('tenantxi.cache.store', 'redis');

        if ($useTags) {
            return Cache::store($store)->tags(["tenant:{$tenant->getTenantKey()}"])->flush();
        }

        return $this->cache()->flush();
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        $tenant = tenantxi()->current();

        if (!$tenant) {
            return $default;
        }

        return $tenant->getSetting($key, $default);
    }

    public function planLimit(string $key, mixed $default = null): mixed
    {
        $tenant = tenantxi()->current();

        if (!$tenant || !method_exists($tenant, 'getPlanLimit')) {
            return $default;
        }

        return $tenant->getPlanLimit($key, $default);
    }
}
