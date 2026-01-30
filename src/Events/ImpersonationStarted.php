<?php

namespace Tenantxi\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Tenantxi\Models\Contracts\TenantContract;

class ImpersonationStarted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public TenantContract $tenant,
        public ?string $initiatedBy = null,
        public ?string $redirectUrl = null
    ) {}
}
