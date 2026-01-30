<?php

namespace Tenantxi\Resolvers;

use Illuminate\Http\Request;
use Tenantxi\Models\Contracts\TenantContract;

interface TenantResolver
{
    public function resolve(Request $request): ?TenantContract;

    public function getIdentifier(Request $request): ?string;
}
