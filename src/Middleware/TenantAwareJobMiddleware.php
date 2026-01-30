<?php

namespace Tenantxi\Middleware;

use Closure;
use Tenantxi\Bootstrappers\QueueBootstrapper;

class TenantAwareJobMiddleware
{
    public function handle($job, Closure $next)
    {
        if (property_exists($job, 'tenantId') && $job->tenantId) {
            $model = config('tenantxi.tenant_model');
            $tenant = $model::find($job->tenantId);

            if ($tenant) {
                tenantxi()->initialize($tenant);
            }
        }

        try {
            return $next($job);
        } finally {
            tenantxi()->end();
        }
    }
}
