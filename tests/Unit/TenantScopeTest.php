<?php

namespace Tenantxi\Tests\Unit;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tenantxi\Models\Tenant;
use Tenantxi\Tests\TestCase;
use Tenantxi\Traits\BelongsToTenant;

class TenantScopeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');

        // Create a test model table
        Schema::create('test_documents', function (Blueprint $table) {
            $table->id();
            $table->uuid('tenant_id');
            $table->string('title');
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants');
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('test_documents');
        parent::tearDown();
    }

    public function test_scope_filters_by_current_tenant(): void
    {
        $tenant1 = Tenant::create([
            'name' => 'Tenant 1',
            'slug' => 'tenant-1',
            'api_key' => Tenant::generateApiKey(),
        ]);

        $tenant2 = Tenant::create([
            'name' => 'Tenant 2',
            'slug' => 'tenant-2',
            'api_key' => Tenant::generateApiKey(),
        ]);

        // Create documents for both tenants
        TestDocument::withoutEvents(function () use ($tenant1, $tenant2) {
            TestDocument::create(['tenant_id' => $tenant1->id, 'title' => 'Doc 1']);
            TestDocument::create(['tenant_id' => $tenant1->id, 'title' => 'Doc 2']);
            TestDocument::create(['tenant_id' => $tenant2->id, 'title' => 'Doc 3']);
        });

        // Set current tenant and verify scope
        tenantxi()->initialize($tenant1);

        $docs = TestDocument::all();

        $this->assertEquals(2, $docs->count());
        $this->assertTrue($docs->every(fn ($d) => $d->tenant_id === $tenant1->id));

        tenantxi()->end();
    }

    public function test_without_tenant_scope_returns_all(): void
    {
        $tenant1 = Tenant::create([
            'name' => 'Tenant 1',
            'slug' => 'tenant-1',
            'api_key' => Tenant::generateApiKey(),
        ]);

        $tenant2 = Tenant::create([
            'name' => 'Tenant 2',
            'slug' => 'tenant-2',
            'api_key' => Tenant::generateApiKey(),
        ]);

        TestDocument::withoutEvents(function () use ($tenant1, $tenant2) {
            TestDocument::create(['tenant_id' => $tenant1->id, 'title' => 'Doc 1']);
            TestDocument::create(['tenant_id' => $tenant2->id, 'title' => 'Doc 2']);
        });

        tenantxi()->initialize($tenant1);

        $allDocs = TestDocument::withoutTenant()->get();

        $this->assertEquals(2, $allDocs->count());

        tenantxi()->end();
    }

    public function test_for_tenant_scope_queries_specific_tenant(): void
    {
        $tenant1 = Tenant::create([
            'name' => 'Tenant 1',
            'slug' => 'tenant-1',
            'api_key' => Tenant::generateApiKey(),
        ]);

        $tenant2 = Tenant::create([
            'name' => 'Tenant 2',
            'slug' => 'tenant-2',
            'api_key' => Tenant::generateApiKey(),
        ]);

        TestDocument::withoutEvents(function () use ($tenant1, $tenant2) {
            TestDocument::create(['tenant_id' => $tenant1->id, 'title' => 'Doc 1']);
            TestDocument::create(['tenant_id' => $tenant2->id, 'title' => 'Doc 2']);
        });

        tenantxi()->initialize($tenant1);

        $tenant2Docs = (new TestDocument)->forTenant($tenant2->id)->get();

        $this->assertEquals(1, $tenant2Docs->count());
        $this->assertEquals('Doc 2', $tenant2Docs->first()->title);

        tenantxi()->end();
    }

    public function test_creating_model_auto_sets_tenant_id(): void
    {
        $tenant = Tenant::create([
            'name' => 'Test Tenant',
            'slug' => 'test-tenant',
            'api_key' => Tenant::generateApiKey(),
        ]);

        tenantxi()->initialize($tenant);

        $doc = TestDocument::create(['title' => 'Auto Tenant Doc']);

        $this->assertEquals($tenant->id, $doc->tenant_id);

        tenantxi()->end();
    }
}

// Test model for scope testing
class TestDocument extends \Illuminate\Database\Eloquent\Model
{
    use BelongsToTenant;

    protected $table = 'test_documents';
    protected $fillable = ['tenant_id', 'title'];
}
