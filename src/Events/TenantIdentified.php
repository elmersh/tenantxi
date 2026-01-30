<?php

namespace Tenantxi\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Tenantxi\Models\Contracts\TenantContract;

class TenantIdentified
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public TenantContract $tenant
    ) {}
}
