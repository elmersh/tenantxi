<?php

namespace Tenantxi\Resolvers;

use Illuminate\Http\Request;
use Tenantxi\Models\Contracts\TenantContract;

class SubdomainResolver implements TenantResolver
{
    public function resolve(Request $request): ?TenantContract
    {
        $subdomain = $this->getIdentifier($request);

        if (!$subdomain) {
            return null;
        }

        $model = config('tenantxi.tenant_model');

        return $model::where('slug', $subdomain)
            ->orWhere('domain', $subdomain)
            ->first();
    }

    public function getIdentifier(Request $request): ?string
    {
        $host = $request->getHost();
        $parts = explode('.', $host);

        // Need at least 3 parts for subdomain (e.g., tenant.example.com)
        if (count($parts) < 3) {
            return null;
        }

        $subdomain = $parts[0];

        // Skip common non-tenant subdomains
        $reserved = ['www', 'api', 'admin', 'app', 'mail', 'ftp'];
        if (in_array($subdomain, $reserved)) {
            return null;
        }

        return $subdomain;
    }
}
