<?php

namespace Tenantxi\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tenantxi\Events\TenantIdentified;
use Tenantxi\Exceptions\TenantNotFoundException;

class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->resolveTenant($request);

        if (!$tenant) {
            throw new TenantNotFoundException('Tenant could not be identified.');
        }

        tenantxi()->setCurrent($tenant);

        event(new TenantIdentified($tenant));

        return $next($request);
    }

    protected function resolveTenant(Request $request)
    {
        $resolvers = config('tenantxi.resolvers', []);

        foreach ($resolvers as $resolverClass) {
            $resolver = app($resolverClass);

            if ($tenant = $resolver->resolve($request)) {
                return $tenant;
            }
        }

        return null;
    }
}
