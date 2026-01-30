<?php

namespace Tenantxi\Tests\Unit;

use Tenantxi\Models\Tenant;
use Tenantxi\Tests\TestCase;

class TenantModelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
    }

    public function test_can_create_tenant(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test Company',
            'slug' => 'test-company',
            'api_key' => Tenant::generateApiKey(),
        ]);

        $this->assertNotNull($tenant->id);
        $this->assertEquals('Test Company', $tenant->name);
        $this->assertEquals('test-company', $tenant->slug);
    }

    public function test_generate_api_key_has_correct_format(): void
    {
        $apiKey = Tenant::generateApiKey();

        $this->assertStringStartsWith('txi_', $apiKey);
        $this->assertEquals(68, strlen($apiKey)); // txi_ (4) + 64 hex chars
    }

    public function test_settings_are_cast_to_array(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test Company',
            'slug' => 'test-company',
            'api_key' => Tenant::generateApiKey(),
            'settings' => ['theme' => 'dark', 'locale' => 'es'],
        ]);

        $this->assertIsArray($tenant->settings);
        $this->assertEquals('dark', $tenant->settings['theme']);
    }

    public function test_can_get_and_set_settings(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test Company',
            'slug' => 'test-company',
            'api_key' => Tenant::generateApiKey(),
        ]);

        $tenant->setSetting('notifications.email', true);

        $this->assertTrue($tenant->getSetting('notifications.email'));
        $this->assertEquals('default', $tenant->getSetting('missing.key', 'default'));
    }

    public function test_is_active_returns_boolean(): void
    {
        $activeTenant = Tenant::create([
            'name' => 'Active',
            'slug' => 'active',
            'api_key' => Tenant::generateApiKey(),
            'is_active' => true,
        ]);

        $inactiveTenant = Tenant::create([
            'name' => 'Inactive',
            'slug' => 'inactive',
            'api_key' => Tenant::generateApiKey(),
            'is_active' => false,
        ]);

        $this->assertTrue($activeTenant->isActive());
        $this->assertFalse($inactiveTenant->isActive());
    }

    public function test_active_scope_filters_correctly(): void
    {
        Tenant::create([
            'name' => 'Active',
            'slug' => 'active',
            'api_key' => Tenant::generateApiKey(),
            'is_active' => true,
        ]);

        Tenant::create([
            'name' => 'Inactive',
            'slug' => 'inactive',
            'api_key' => Tenant::generateApiKey(),
            'is_active' => false,
        ]);

        $this->assertEquals(1, Tenant::active()->count());
    }

    public function test_can_find_by_api_key(): void
    {
        $apiKey = Tenant::generateApiKey();

        $tenant = Tenant::create([
            'name' => 'Test',
            'slug' => 'test',
            'api_key' => $apiKey,
        ]);

        $found = Tenant::byApiKey($apiKey)->first();

        $this->assertNotNull($found);
        $this->assertEquals($tenant->id, $found->id);
    }
}
