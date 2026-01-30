<?php

namespace Tenantxi\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Tenantxi\TenantxiServiceProvider;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }

    protected function getPackageProviders($app): array
    {
        return [
            TenantxiServiceProvider::class,
        ];
    }

    protected function getPackageAliases($app): array
    {
        return [
            'Tenantxi' => \Tenantxi\Facades\Tenantxi::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        $app['config']->set('tenantxi.tenant_model', \Tenantxi\Models\Tenant::class);
    }
}
