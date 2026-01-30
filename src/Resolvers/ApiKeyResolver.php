<?php

namespace Tenantxi\Resolvers;

use Illuminate\Http\Request;
use Tenantxi\Models\Contracts\TenantContract;

class ApiKeyResolver implements TenantResolver
{
    public function resolve(Request $request): ?TenantContract
    {
        $apiKey = $this->getIdentifier($request);

        if (!$apiKey) {
            return null;
        }

        $model = config('tenantxi.tenant_model');

        return $model::where('api_key', $apiKey)->first();
    }

    public function getIdentifier(Request $request): ?string
    {
        // Check Authorization header for Bearer txi_ tokens
        $authHeader = $request->header('Authorization');

        if ($authHeader && str_starts_with($authHeader, 'Bearer ')) {
            $token = substr($authHeader, 7);

            // Only handle txi_ prefixed tokens (our API keys)
            if (str_starts_with($token, 'txi_')) {
                return $token;
            }
        }

        // Fallback to X-API-Key header
        return $request->header('X-API-Key');
    }
}
