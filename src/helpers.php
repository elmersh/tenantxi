<?php

use Tenantxi\Services\TenantService;
use Tenantxi\Services\TenantContextService;

if (!function_exists('tenantxi')) {
    function tenantxi(): TenantService
    {
        return app('tenantxi');
    }
}

if (!function_exists('tenant')) {
    function tenant(): ?Tenantxi\Models\Contracts\TenantContract
    {
        return tenantxi()->current();
    }
}

if (!function_exists('tenant_id')) {
    function tenant_id(): ?string
    {
        return tenantxi()->getTenantKey();
    }
}

if (!function_exists('tenant_context')) {
    function tenant_context(): TenantContextService
    {
        return app(TenantContextService::class);
    }
}

if (!function_exists('tenant_cache')) {
    function tenant_cache(?string $key = null): mixed
    {
        return tenant_context()->cache($key);
    }
}

if (!function_exists('tenant_storage')) {
    function tenant_storage(): mixed
    {
        return tenant_context()->storage();
    }
}

if (!function_exists('tenant_setting')) {
    function tenant_setting(string $key, mixed $default = null): mixed
    {
        return tenant_context()->setting($key, $default);
    }
}
