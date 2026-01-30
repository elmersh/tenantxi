<?php

namespace Tenantxi\Tests\Feature;

use Tenantxi\Impersonation\ImpersonationToken;
use Tenantxi\Impersonation\TenantImpersonation;
use Tenantxi\Models\Tenant;
use Tenantxi\Tests\TestCase;

class ImpersonationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
    }

    public function test_can_generate_impersonation_token(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test',
            'slug' => 'test',
            'api_key' => Tenant::generateApiKey(),
        ]);

        $impersonation = app(TenantImpersonation::class);
        $token = $impersonation->impersonate($tenant, '/dashboard', 'admin@test.com');

        $this->assertNotNull($token);
        $this->assertInstanceOf(ImpersonationToken::class, $token);
        $this->assertEquals($tenant->id, $token->tenant_id);
        $this->assertEquals('/dashboard', $token->redirect_url);
        $this->assertEquals('admin@test.com', $token->initiated_by);
    }

    public function test_token_expires_after_ttl(): void
    {
        config(['tenantxi.impersonation.ttl' => 1]); // 1 second

        $tenant = Tenant::create([
            'name' => 'Test',
            'slug' => 'test',
            'api_key' => Tenant::generateApiKey(),
        ]);

        $token = ImpersonationToken::generate($tenant->id);

        $this->assertFalse($token->isExpired());

        // Fast forward time
        $this->travel(2)->seconds();

        $token->refresh();
        $this->assertTrue($token->isExpired());
    }

    public function test_token_can_only_be_used_once(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test',
            'slug' => 'test',
            'api_key' => Tenant::generateApiKey(),
        ]);

        $token = ImpersonationToken::generate($tenant->id);

        $this->assertTrue($token->isValid());

        $token->markAsUsed();

        $this->assertFalse($token->isValid());
        $this->assertTrue($token->isUsed());
    }

    public function test_can_find_token_by_string(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test',
            'slug' => 'test',
            'api_key' => Tenant::generateApiKey(),
        ]);

        $token = ImpersonationToken::generate($tenant->id);

        $found = ImpersonationToken::findByToken($token->token);

        $this->assertNotNull($found);
        $this->assertEquals($token->id, $found->id);
    }

    public function test_impersonation_url_is_generated(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test',
            'slug' => 'test',
            'api_key' => Tenant::generateApiKey(),
        ]);

        $impersonation = app(TenantImpersonation::class);
        $token = $impersonation->impersonate($tenant);
        $url = $impersonation->getImpersonationUrl($token);

        $this->assertStringContainsString('/tenantxi/impersonate/', $url);
        $this->assertStringContainsString($token->token, $url);
    }
}
