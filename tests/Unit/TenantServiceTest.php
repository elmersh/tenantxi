<?php

namespace Tenantxi\Tests\Unit;

use Tenantxi\Models\Tenant;
use Tenantxi\Tests\TestCase;

class TenantServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
    }

    public function test_can_set_and_get_current_tenant(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test Tenant',
            'slug' => 'test-tenant',
            'api_key' => Tenant::generateApiKey(),
        ]);

        tenantxi()->setCurrent($tenant);

        $this->assertNotNull(tenantxi()->current());
        $this->assertEquals($tenant->id, tenantxi()->current()->id);
    }

    public function test_check_returns_false_when_no_tenant(): void
    {
        $this->assertFalse(tenantxi()->check());
    }

    public function test_check_returns_true_when_tenant_set(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test Tenant',
            'slug' => 'test-tenant',
            'api_key' => Tenant::generateApiKey(),
        ]);

        tenantxi()->setCurrent($tenant);

        $this->assertTrue(tenantxi()->check());
    }

    public function test_can_run_callback_in_tenant_context(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test Tenant',
            'slug' => 'test-tenant',
            'api_key' => Tenant::generateApiKey(),
        ]);

        $result = tenantxi()->run($tenant, function ($t) {
            return $t->name;
        });

        $this->assertEquals('Test Tenant', $result);
        $this->assertNull(tenantxi()->current());
    }

    public function test_initialize_and_end_work_correctly(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test Tenant',
            'slug' => 'test-tenant',
            'api_key' => Tenant::generateApiKey(),
        ]);

        tenantxi()->initialize($tenant);
        $this->assertTrue(tenantxi()->isInitialized());
        $this->assertEquals($tenant->id, tenantxi()->getTenantKey());

        tenantxi()->end();
        $this->assertFalse(tenantxi()->isInitialized());
        $this->assertNull(tenantxi()->current());
    }
}
