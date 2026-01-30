<?php

namespace Tenantxi\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tenantxi\Events\TenancyInitialized;

class InitializeTenancy
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = tenantxi()->current();

        if ($tenant) {
            tenantxi()->initialize($tenant);
            event(new TenancyInitialized($tenant));
        }

        try {
            return $next($request);
        } finally {
            if ($tenant) {
                tenantxi()->end();
            }
        }
    }
}
