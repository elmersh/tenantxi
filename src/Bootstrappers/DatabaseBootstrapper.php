<?php

namespace Tenantxi\Bootstrappers;

use Illuminate\Support\Facades\DB;
use Tenantxi\Models\Contracts\TenantContract;

class DatabaseBootstrapper implements TenancyBootstrapper
{
    protected ?string $originalConnection = null;

    public function bootstrap(TenantContract $tenant): void
    {
        if (!config('tenantxi.database.multi_database', false)) {
            return;
        }

        $this->originalConnection = DB::getDefaultConnection();

        $tenantConnection = $this->getTenantConnectionName($tenant);

        $this->configureTenantConnection($tenant, $tenantConnection);

        DB::setDefaultConnection($tenantConnection);
        DB::purge($tenantConnection);
        DB::reconnect($tenantConnection);
    }

    public function revert(): void
    {
        if ($this->originalConnection !== null) {
            DB::setDefaultConnection($this->originalConnection);
            $this->originalConnection = null;
        }
    }

    protected function getTenantConnectionName(TenantContract $tenant): string
    {
        return 'tenant_' . $tenant->getTenantKey();
    }

    protected function configureTenantConnection(TenantContract $tenant, string $connectionName): void
    {
        $templateConnection = config('tenantxi.database.template_connection', 'tenant_template');
        $templateConfig = config("database.connections.{$templateConnection}");

        if (!$templateConfig) {
            $templateConfig = config('database.connections.' . config('database.default'));
        }

        $tenantConfig = array_merge($templateConfig, [
            'database' => $this->getTenantDatabaseName($tenant),
        ]);

        config(["database.connections.{$connectionName}" => $tenantConfig]);
    }

    protected function getTenantDatabaseName(TenantContract $tenant): string
    {
        $prefix = config('database.connections.' . config('database.default') . '.database', 'tenant');

        return $prefix . '_' . $tenant->getTenantKey();
    }

    public function createDatabase(TenantContract $tenant): bool
    {
        $databaseName = $this->getTenantDatabaseName($tenant);
        $driver = config('database.default');

        return match ($driver) {
            'mysql' => $this->createMySqlDatabase($databaseName),
            'pgsql' => $this->createPostgresDatabase($databaseName),
            default => false,
        };
    }

    protected function createMySqlDatabase(string $name): bool
    {
        return DB::statement("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    protected function createPostgresDatabase(string $name): bool
    {
        $exists = DB::select("SELECT 1 FROM pg_database WHERE datname = ?", [$name]);

        if (empty($exists)) {
            DB::statement("CREATE DATABASE \"{$name}\"");
        }

        return true;
    }

    public function dropDatabase(TenantContract $tenant): bool
    {
        $databaseName = $this->getTenantDatabaseName($tenant);
        $driver = config('database.default');

        return match ($driver) {
            'mysql' => DB::statement("DROP DATABASE IF EXISTS `{$databaseName}`"),
            'pgsql' => DB::statement("DROP DATABASE IF EXISTS \"{$databaseName}\""),
            default => false,
        };
    }
}
