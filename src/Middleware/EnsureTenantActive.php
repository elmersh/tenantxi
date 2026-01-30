<?php

namespace Tenantxi\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tenantxi\Exceptions\TenantInactiveException;

class EnsureTenantActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = tenantxi()->current();

        if ($tenant && !$tenant->isActive()) {
            throw new TenantInactiveException('Tenant account is inactive.');
        }

        return $next($request);
    }
}
