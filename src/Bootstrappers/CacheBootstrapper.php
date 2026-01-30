<?php

namespace Tenantxi\Bootstrappers;

use Illuminate\Support\Facades\Cache;
use Tenantxi\Models\Contracts\TenantContract;

class CacheBootstrapper implements TenancyBootstrapper
{
    protected ?string $originalPrefix = null;

    public function bootstrap(TenantContract $tenant): void
    {
        $useTags = config('tenantxi.cache.use_tags', true);
        $store = config('tenantxi.cache.store', 'redis');

        if ($useTags && $this->storeSupportsTagging($store)) {
            $this->bootstrapWithTags($tenant);
        } else {
            $this->bootstrapWithPrefix($tenant);
        }
    }

    public function revert(): void
    {
        if ($this->originalPrefix !== null) {
            $store = Cache::getStore();
            if (method_exists($store, 'setPrefix')) {
                $store->setPrefix($this->originalPrefix);
            }
            $this->originalPrefix = null;
        }

        app()->forgetInstance('cache.tenant');
    }

    protected function bootstrapWithTags(TenantContract $tenant): void
    {
        $store = config('tenantxi.cache.store', 'redis');
        $tag = "tenant:{$tenant->getTenantKey()}";

        app()->singleton('cache.tenant', function () use ($store, $tag) {
            return Cache::store($store)->tags([$tag]);
        });
    }

    protected function bootstrapWithPrefix(TenantContract $tenant): void
    {
        $store = Cache::getStore();

        if (method_exists($store, 'getPrefix')) {
            $this->originalPrefix = $store->getPrefix();
        }

        $prefix = config('tenantxi.cache.prefix', 'tenant_') . $tenant->getTenantKey() . '_';

        if (method_exists($store, 'setPrefix')) {
            $store->setPrefix($prefix);
        }
    }

    protected function storeSupportsTagging(string $store): bool
    {
        $driver = config("cache.stores.{$store}.driver");

        return in_array($driver, ['redis', 'memcached', 'array']);
    }
}
