<?php

namespace Tenantxi\Console\Commands;

use Illuminate\Console\Command;
use Tenantxi\Models\Tenant;

class TenantCreateCommand extends Command
{
    protected $signature = 'tenantxi:create
                            {name : The tenant name}
                            {--slug= : The tenant slug}
                            {--domain= : The tenant domain}
                            {--plan= : The tenant plan}
                            {--inactive : Create as inactive}';

    protected $description = 'Create a new tenant';

    public function handle(): int
    {
        $model = config('tenantxi.tenant_model');

        $name = $this->argument('name');
        $slug = $this->option('slug') ?? \Illuminate\Support\Str::slug($name);

        // Check if slug already exists
        if ($model::where('slug', $slug)->exists()) {
            $this->error("A tenant with slug '{$slug}' already exists.");
            return self::FAILURE;
        }

        $tenant = $model::create([
            'name' => $name,
            'slug' => $slug,
            'domain' => $this->option('domain'),
            'plan' => $this->option('plan'),
            'api_key' => Tenant::generateApiKey(),
            'is_active' => !$this->option('inactive'),
            'settings' => [],
        ]);

        $this->info("Tenant created successfully!");
        $this->newLine();

        $this->table(
            ['Field', 'Value'],
            [
                ['ID', $tenant->id],
                ['Name', $tenant->name],
                ['Slug', $tenant->slug],
                ['Domain', $tenant->domain ?? '-'],
                ['Plan', $tenant->plan ?? '-'],
                ['API Key', $tenant->api_key],
                ['Active', $tenant->is_active ? 'Yes' : 'No'],
            ]
        );

        $this->newLine();
        $this->warn('Save the API key securely. It will not be shown again.');

        return self::SUCCESS;
    }
}
