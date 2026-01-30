<?php

namespace Tenantxi\Bootstrappers;

use Tenantxi\Models\Contracts\TenantContract;

interface TenancyBootstrapper
{
    public function bootstrap(TenantContract $tenant): void;

    public function revert(): void;
}
