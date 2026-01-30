<?php

namespace Tenantxi\Services;

use Tenantxi\Bootstrappers\TenancyBootstrapper;
use Tenantxi\Models\Contracts\TenantContract;

class TenantService
{
    protected ?TenantContract $currentTenant = null;
    protected array $bootstrappers = [];
    protected bool $initialized = false;

    public function current(): ?TenantContract
    {
        return $this->currentTenant;
    }

    public function setCurrent(?TenantContract $tenant): self
    {
        $this->currentTenant = $tenant;
        return $this;
    }

    public function check(): bool
    {
        return $this->currentTenant !== null;
    }

    public function initialize(TenantContract $tenant): self
    {
        $this->currentTenant = $tenant;
        $this->runBootstrappers($tenant);
        $this->initialized = true;

        return $this;
    }

    public function end(): self
    {
        $this->revertBootstrappers();
        $this->currentTenant = null;
        $this->initialized = false;

        return $this;
    }

    public function run(TenantContract $tenant, callable $callback): mixed
    {
        $previousTenant = $this->currentTenant;
        $wasInitialized = $this->initialized;

        $this->initialize($tenant);

        try {
            return $callback($tenant);
        } finally {
            $this->end();

            if ($previousTenant && $wasInitialized) {
                $this->initialize($previousTenant);
            }
        }
    }

    public function runForMultiple(array $tenants, callable $callback): array
    {
        $results = [];

        foreach ($tenants as $tenant) {
            $results[$tenant->getTenantKey()] = $this->run($tenant, $callback);
        }

        return $results;
    }

    protected function runBootstrappers(TenantContract $tenant): void
    {
        $bootstrapperClasses = config('tenantxi.bootstrappers', []);

        foreach ($bootstrapperClasses as $bootstrapperClass) {
            /** @var TenancyBootstrapper $bootstrapper */
            $bootstrapper = app($bootstrapperClass);
            $bootstrapper->bootstrap($tenant);
            $this->bootstrappers[] = $bootstrapper;
        }
    }

    protected function revertBootstrappers(): void
    {
        // Revert in reverse order
        foreach (array_reverse($this->bootstrappers) as $bootstrapper) {
            $bootstrapper->revert();
        }

        $this->bootstrappers = [];
    }

    public function isInitialized(): bool
    {
        return $this->initialized;
    }

    public function getTenantKey(): ?string
    {
        return $this->currentTenant?->getTenantKey();
    }
}
