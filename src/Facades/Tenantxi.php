<?php

namespace Tenantxi\Facades;

use Illuminate\Support\Facades\Facade;
use Tenantxi\Models\Contracts\TenantContract;

/**
 * @method static TenantContract|null current()
 * @method static self setCurrent(?TenantContract $tenant)
 * @method static bool check()
 * @method static self initialize(TenantContract $tenant)
 * @method static self end()
 * @method static mixed run(TenantContract $tenant, callable $callback)
 * @method static array runForMultiple(array $tenants, callable $callback)
 * @method static bool isInitialized()
 * @method static string|null getTenantKey()
 * @method static \Tenantxi\Impersonation\ImpersonationToken impersonate(TenantContract $tenant, ?string $redirectUrl = null, ?string $initiatedBy = null)
 * @method static string getImpersonationUrl(\Tenantxi\Impersonation\ImpersonationToken $token)
 * @method static \Illuminate\Http\RedirectResponse makeImpersonationResponse(string $tokenString)
 * @method static bool isImpersonating()
 * @method static \Illuminate\Http\RedirectResponse stopImpersonating()
 *
 * @see \Tenantxi\Services\TenantService
 */
class Tenantxi extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'tenantxi';
    }
}
