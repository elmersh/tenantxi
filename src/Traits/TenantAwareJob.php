<?php

namespace Tenantxi\Traits;

use Tenantxi\Models\Contracts\TenantContract;

trait TenantAwareJob
{
    public ?string $tenantId = null;

    public function initializeTenantAwareJob(): void
    {
        if ($tenant = tenantxi()->current()) {
            $this->tenantId = $tenant->getTenantKey();
        }
    }

    public function middleware(): array
    {
        return array_merge(
            $this->tenantAwareMiddleware(),
            method_exists(parent::class, 'middleware') ? parent::middleware() : []
        );
    }

    protected function tenantAwareMiddleware(): array
    {
        return [
            new \Tenantxi\Middleware\TenantAwareJobMiddleware,
        ];
    }

    public function getTenantId(): ?string
    {
        return $this->tenantId;
    }

    public function setTenantId(?string $tenantId): self
    {
        $this->tenantId = $tenantId;
        return $this;
    }

    public function withTenant(TenantContract $tenant): self
    {
        $this->tenantId = $tenant->getTenantKey();
        return $this;
    }
}
