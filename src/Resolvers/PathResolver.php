<?php

namespace Tenantxi\Resolvers;

use Illuminate\Http\Request;
use Tenantxi\Models\Contracts\TenantContract;

class PathResolver implements TenantResolver
{
    public function resolve(Request $request): ?TenantContract
    {
        $identifier = $this->getIdentifier($request);

        if (!$identifier) {
            return null;
        }

        $model = config('tenantxi.tenant_model');

        return $model::where('slug', $identifier)->first();
    }

    public function getIdentifier(Request $request): ?string
    {
        $segments = $request->segments();

        if (empty($segments)) {
            return null;
        }

        // First segment is the tenant slug (e.g., /acme/api/users)
        return $segments[0];
    }
}
