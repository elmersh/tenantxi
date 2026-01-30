<?php

namespace Tenantxi\Bootstrappers;

use Illuminate\Support\Facades\Redis;
use Tenantxi\Models\Contracts\TenantContract;

class RedisBootstrapper implements TenancyBootstrapper
{
    protected ?string $originalPrefix = null;

    public function bootstrap(TenantContract $tenant): void
    {
        $connection = Redis::connection();
        $client = $connection->client();

        // Get current prefix
        if (method_exists($client, 'getOption')) {
            $this->originalPrefix = $client->getOption(\Redis::OPT_PREFIX) ?: '';
        }

        $prefix = config('tenantxi.cache.prefix', 'tenant_') . $tenant->getTenantKey() . ':';

        if (method_exists($client, 'setOption')) {
            $client->setOption(\Redis::OPT_PREFIX, $prefix);
        }
    }

    public function revert(): void
    {
        if ($this->originalPrefix !== null) {
            $connection = Redis::connection();
            $client = $connection->client();

            if (method_exists($client, 'setOption')) {
                $client->setOption(\Redis::OPT_PREFIX, $this->originalPrefix);
            }

            $this->originalPrefix = null;
        }
    }
}
