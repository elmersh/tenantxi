<?php

namespace Tenantxi\Console\Commands;

use Illuminate\Console\Command;
use Tenantxi\Impersonation\TenantImpersonation;

class TenantImpersonateCommand extends Command
{
    protected $signature = 'tenantxi:impersonate
                            {tenant : The tenant ID or slug}
                            {--redirect= : Redirect URL after impersonation}
                            {--by= : Who is initiating the impersonation}';

    protected $description = 'Generate an impersonation URL for a tenant';

    public function handle(TenantImpersonation $impersonation): int
    {
        if (!config('tenantxi.impersonation.enabled', true)) {
            $this->error('Impersonation is disabled in configuration.');
            return self::FAILURE;
        }

        $model = config('tenantxi.tenant_model');
        $identifier = $this->argument('tenant');

        $tenant = $model::find($identifier) ?? $model::where('slug', $identifier)->first();

        if (!$tenant) {
            $this->error("Tenant not found: {$identifier}");
            return self::FAILURE;
        }

        if (!$tenant->isActive()) {
            $this->warn('Warning: This tenant is inactive.');
        }

        $token = $impersonation->impersonate(
            $tenant,
            $this->option('redirect'),
            $this->option('by') ?? 'console'
        );

        $url = $impersonation->getImpersonationUrl($token);

        $this->info("Impersonation URL generated for: {$tenant->name}");
        $this->newLine();
        $this->line($url);
        $this->newLine();
        $this->warn("Expires at: {$token->expires_at->format('Y-m-d H:i:s')}");
        $this->warn("This URL can only be used once.");

        return self::SUCCESS;
    }
}
