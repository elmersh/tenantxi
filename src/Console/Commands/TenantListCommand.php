<?php

namespace Tenantxi\Console\Commands;

use Illuminate\Console\Command;

class TenantListCommand extends Command
{
    protected $signature = 'tenantxi:list
                            {--active : Only show active tenants}
                            {--inactive : Only show inactive tenants}';

    protected $description = 'List all tenants';

    public function handle(): int
    {
        $model = config('tenantxi.tenant_model');
        $query = $model::query();

        if ($this->option('active')) {
            $query->where('is_active', true);
        } elseif ($this->option('inactive')) {
            $query->where('is_active', false);
        }

        $tenants = $query->get();

        if ($tenants->isEmpty()) {
            $this->warn('No tenants found.');
            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Name', 'Slug', 'Domain', 'Plan', 'Active', 'Created'],
            $tenants->map(fn ($t) => [
                $t->id,
                $t->name,
                $t->slug ?? '-',
                $t->domain ?? '-',
                $t->plan ?? '-',
                $t->is_active ? 'Yes' : 'No',
                $t->created_at->format('Y-m-d'),
            ])
        );

        $this->info("Total: {$tenants->count()} tenant(s)");

        return self::SUCCESS;
    }
}
