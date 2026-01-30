<?php

namespace Tenantxi\Bootstrappers;

use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Queue;
use Tenantxi\Models\Contracts\TenantContract;

class QueueBootstrapper implements TenancyBootstrapper
{
    protected static bool $registered = false;

    public function bootstrap(TenantContract $tenant): void
    {
        $this->registerPayloadCallback();
    }

    public function revert(): void
    {
        // Nothing to revert for queue - payload callbacks are global
    }

    protected function registerPayloadCallback(): void
    {
        if (static::$registered) {
            return;
        }

        Queue::createPayloadUsing(function ($connection, $queue, $payload) {
            $tenant = tenantxi()->current();

            if (!$tenant) {
                return [];
            }

            $key = config('tenantxi.queue.payload_key', 'tenant_id');

            return [
                $key => $tenant->getTenantKey(),
            ];
        });

        static::$registered = true;
    }

    public static function restoreTenantForJob(array $payload): void
    {
        $key = config('tenantxi.queue.payload_key', 'tenant_id');
        $tenantId = $payload[$key] ?? null;

        if (!$tenantId) {
            return;
        }

        $model = config('tenantxi.tenant_model');
        $tenant = $model::find($tenantId);

        if ($tenant) {
            tenantxi()->initialize($tenant);
        }
    }
}
