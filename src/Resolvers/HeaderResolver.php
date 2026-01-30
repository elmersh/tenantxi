<?php

namespace Tenantxi\Resolvers;

use Illuminate\Http\Request;
use Tenantxi\Models\Contracts\TenantContract;

class HeaderResolver implements TenantResolver
{
    public function resolve(Request $request): ?TenantContract
    {
        $identifier = $this->getIdentifier($request);

        if (!$identifier) {
            return null;
        }

        $model = config('tenantxi.tenant_model');

        return $model::find($identifier);
    }

    public function getIdentifier(Request $request): ?string
    {
        $headerName = config('tenantxi.header.name', 'X-Tenant-ID');

        return $request->header($headerName);
    }
}
