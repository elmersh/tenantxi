<?php

namespace Tenantxi\Tests\Feature;

use Illuminate\Http\Request;
use Tenantxi\Models\Tenant;
use Tenantxi\Resolvers\ApiKeyResolver;
use Tenantxi\Resolvers\HeaderResolver;
use Tenantxi\Tests\TestCase;

class ResolverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
    }

    public function test_header_resolver_finds_tenant_by_id(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test',
            'slug' => 'test',
            'api_key' => Tenant::generateApiKey(),
        ]);

        $request = Request::create('/api/test', 'GET');
        $request->headers->set('X-Tenant-ID', $tenant->id);

        $resolver = new HeaderResolver();
        $resolved = $resolver->resolve($request);

        $this->assertNotNull($resolved);
        $this->assertEquals($tenant->id, $resolved->id);
    }

    public function test_header_resolver_returns_null_for_missing_header(): void
    {
        $request = Request::create('/api/test', 'GET');

        $resolver = new HeaderResolver();
        $resolved = $resolver->resolve($request);

        $this->assertNull($resolved);
    }

    public function test_api_key_resolver_finds_tenant(): void
    {
        $apiKey = Tenant::generateApiKey();

        $tenant = Tenant::create([
            'name' => 'Test',
            'slug' => 'test',
            'api_key' => $apiKey,
        ]);

        $request = Request::create('/api/test', 'GET');
        $request->headers->set('Authorization', "Bearer {$apiKey}");

        $resolver = new ApiKeyResolver();
        $resolved = $resolver->resolve($request);

        $this->assertNotNull($resolved);
        $this->assertEquals($tenant->id, $resolved->id);
    }

    public function test_api_key_resolver_ignores_non_txi_tokens(): void
    {
        $request = Request::create('/api/test', 'GET');
        $request->headers->set('Authorization', 'Bearer some-jwt-token-here');

        $resolver = new ApiKeyResolver();
        $resolved = $resolver->resolve($request);

        $this->assertNull($resolved);
    }

    public function test_api_key_resolver_uses_x_api_key_header(): void
    {
        $apiKey = Tenant::generateApiKey();

        $tenant = Tenant::create([
            'name' => 'Test',
            'slug' => 'test',
            'api_key' => $apiKey,
        ]);

        $request = Request::create('/api/test', 'GET');
        $request->headers->set('X-API-Key', $apiKey);

        $resolver = new ApiKeyResolver();
        $resolved = $resolver->resolve($request);

        $this->assertNotNull($resolved);
        $this->assertEquals($tenant->id, $resolved->id);
    }
}
