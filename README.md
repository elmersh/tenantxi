# TenantXI

Lightweight multitenancy package for Laravel APIs. Single-database architecture with automatic tenant scoping.

## Features

- **Automatic Tenant Scoping** - Global scopes on models with a simple trait
- **Flexible Resolution** - Identify tenants via Header, API Key, Subdomain, or Path
- **Scoped Cache** - Redis/cache tags per tenant with automatic isolation
- **Tenant-Aware Jobs** - Queue jobs maintain tenant context automatically
- **Scoped Filesystem** - Separate storage per tenant
- **Impersonation** - Act as a tenant with secure temporary tokens
- **Zero Configuration** - Works out of the box with sensible defaults

## Requirements

- PHP 8.2+
- Laravel 10.x, 11.x, or 12.x

## Installation

```bash
composer require tenantxi/tenantxi
```

Run the install command:

```bash
php artisan tenantxi:install
```

This will:
- Publish the configuration file
- Publish migrations
- Create a `Tenant` model in your app
- Configure your `AppServiceProvider`

Then run migrations:

```bash
php artisan migrate
```

## Quick Start

### 1. Create a Tenant

```bash
php artisan tenantxi:create "Acme Corporation" --slug=acme
```

This outputs the tenant ID and API key. Save the API key securely.

### 2. Add Tenant Scope to Models

Add the `BelongsToTenant` trait to any model that should be tenant-scoped:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Tenantxi\Traits\BelongsToTenant;

class Document extends Model
{
    use BelongsToTenant;

    protected $fillable = ['title', 'content'];
}
```

Add `tenant_id` to your migration:

```php
Schema::create('documents', function (Blueprint $table) {
    $table->id();
    $table->uuid('tenant_id');
    $table->string('title');
    $table->text('content')->nullable();
    $table->timestamps();

    $table->foreign('tenant_id')
        ->references('id')
        ->on('tenants')
        ->onDelete('cascade');
});
```

### 3. Protect API Routes

Add the middleware to your API routes:

```php
use Tenantxi\Middleware\ResolveTenant;
use Tenantxi\Middleware\InitializeTenancy;
use Tenantxi\Middleware\EnsureTenantActive;

Route::middleware([
    ResolveTenant::class,
    InitializeTenancy::class,
    EnsureTenantActive::class,
])->group(function () {
    Route::apiResource('documents', DocumentController::class);
});
```

### 4. Make API Requests

Authenticate requests using one of these methods:

```bash
# Via Authorization header (recommended for API keys)
curl -H "Authorization: Bearer txi_your_api_key_here" \
     https://your-api.com/api/documents

# Via X-API-Key header
curl -H "X-API-Key: txi_your_api_key_here" \
     https://your-api.com/api/documents

# Via X-Tenant-ID header (using tenant UUID)
curl -H "X-Tenant-ID: 550e8400-e29b-41d4-a716-446655440000" \
     https://your-api.com/api/documents
```

That's it! All queries are now automatically scoped to the authenticated tenant.

## Configuration

Publish the config file:

```bash
php artisan vendor:publish --tag=tenantxi-config
```

### Tenant Resolvers

Configure how tenants are identified in `config/tenantxi.php`:

```php
'resolvers' => [
    \Tenantxi\Resolvers\ApiKeyResolver::class,    // Authorization: Bearer txi_xxx
    \Tenantxi\Resolvers\HeaderResolver::class,    // X-Tenant-ID: uuid
    // \Tenantxi\Resolvers\SubdomainResolver::class, // tenant.api.com
    // \Tenantxi\Resolvers\PathResolver::class,      // /tenant-slug/api/...
],
```

Resolvers are executed in order. The first one to return a tenant wins.

### Bootstrappers

Configure what gets scoped per tenant:

```php
'bootstrappers' => [
    \Tenantxi\Bootstrappers\CacheBootstrapper::class,
    \Tenantxi\Bootstrappers\QueueBootstrapper::class,
    \Tenantxi\Bootstrappers\FilesystemBootstrapper::class,
    // \Tenantxi\Bootstrappers\RedisBootstrapper::class,
    // \Tenantxi\Bootstrappers\DatabaseBootstrapper::class, // Multi-DB
],
```

## Usage

### Getting Current Tenant

```php
// Get current tenant
$tenant = tenantxi()->current();

// Check if tenant context exists
if (tenantxi()->check()) {
    // We're in a tenant context
}

// Get tenant ID
$tenantId = tenant_id();

// Using the helper
$tenant = tenant();
```

### Manual Tenant Context

```php
use App\Models\Tenant;

$tenant = Tenant::find($id);

// Run code in tenant context
tenantxi()->run($tenant, function ($tenant) {
    // All queries are scoped to this tenant
    $documents = Document::all();
});

// Or manually initialize/end
tenantxi()->initialize($tenant);
// ... do work ...
tenantxi()->end();
```

### Bypassing Tenant Scope

```php
// Get all records across all tenants
$allDocuments = Document::withoutTenant()->get();

// Query a specific tenant
$documents = Document::forTenant($tenantId)->get();
```

### Tenant Settings

Tenants have a JSON `settings` column for flexible configuration:

```php
$tenant = tenantxi()->current();

// Get a setting
$theme = $tenant->getSetting('theme', 'light');

// Set a setting
$tenant->setSetting('notifications.email', true);

// Set multiple settings
$tenant->setSettings([
    'theme' => 'dark',
    'locale' => 'es',
]);

// Check if setting exists
if ($tenant->hasSetting('theme')) {
    // ...
}

// Using helper
$theme = tenant_setting('theme', 'light');
```

### Tenant Cache

Use tenant-scoped cache:

```php
// Get tenant cache instance
$cache = tenant_cache();

// Cache operations are automatically scoped
$cache->put('key', 'value', 3600);
$value = $cache->get('key');

// Or use the context service
tenant_context()->cacheRemember('key', 3600, fn() => expensive_operation());

// Flush tenant's cache
tenant_context()->cacheFlush();
```

### Tenant Storage

```php
// Get tenant storage instance
$storage = tenant_storage();

// Files are stored in /storage/app/tenants/{tenant_id}/
$storage->put('documents/file.pdf', $content);
$url = $storage->url('documents/file.pdf');
```

### Tenant-Aware Jobs

Jobs automatically maintain tenant context:

```php
// Option 1: Use the trait
class ProcessDocument implements ShouldQueue
{
    use Tenantxi\Traits\TenantAwareJob;

    public function __construct(public Document $document)
    {
        $this->initializeTenantAwareJob(); // Captures current tenant
    }

    public function handle()
    {
        // Tenant context is automatically restored
    }
}

// Option 2: Automatic (if queue bootstrapper is enabled)
// The tenant_id is automatically added to job payload
dispatch(new ProcessDocument($document));
```

## Impersonation

Allow admins to act as a tenant temporarily:

```php
use App\Models\Tenant;

$tenant = Tenant::find($id);

// Generate impersonation token (valid for 60 seconds by default)
$token = tenantxi()->impersonate($tenant, '/dashboard', 'admin@example.com');

// Get the impersonation URL
$url = tenantxi()->getImpersonationUrl($token);
// Returns: https://your-app.com/tenantxi/impersonate/{token}

// Check if currently impersonating
if (tenantxi()->isImpersonating()) {
    $initiatedBy = tenantxi()->getInitiatedBy();
}

// Stop impersonating
return tenantxi()->stopImpersonating();
```

Or via CLI:

```bash
php artisan tenantxi:impersonate acme --by=admin@example.com
```

## Artisan Commands

```bash
# Install the package
php artisan tenantxi:install

# Create a tenant-aware migration
php artisan tenantxi:migration create_posts_table --create=posts
php artisan tenantxi:migration add_tenant_to_comments --table=comments

# List all tenants
php artisan tenantxi:list
php artisan tenantxi:list --active
php artisan tenantxi:list --inactive

# Create a new tenant
php artisan tenantxi:create "Company Name"
php artisan tenantxi:create "Company Name" --slug=company --plan=pro

# Generate impersonation URL
php artisan tenantxi:impersonate {tenant-id-or-slug}
php artisan tenantxi:impersonate acme --redirect=/dashboard --by=admin@example.com
```

## Events

Listen to tenancy events:

```php
use Tenantxi\Events\TenantIdentified;
use Tenantxi\Events\TenancyInitialized;
use Tenantxi\Events\TenancyEnded;
use Tenantxi\Events\ImpersonationStarted;

// In EventServiceProvider
protected $listen = [
    TenantIdentified::class => [
        LogTenantAccess::class,
    ],
    TenancyInitialized::class => [
        SetupTenantContext::class,
    ],
];
```

## Rate Limiting Per Tenant

```php
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;

RateLimiter::for('api', function (Request $request) {
    $tenant = tenantxi()->current();
    $limit = $tenant?->getPlanLimit('requests_per_minute', 60);

    return Limit::perMinute($limit)->by($tenant?->id ?? $request->ip());
});
```

## Multi-Database (Optional)

For strict data isolation requirements (HIPAA, etc.), enable multi-database mode:

```php
// config/tenantxi.php
'database' => [
    'multi_database' => true,
],

'bootstrappers' => [
    // ... other bootstrappers
    \Tenantxi\Bootstrappers\DatabaseBootstrapper::class,
],
```

Each tenant gets their own database. Migrations run per-tenant.

> **Note**: Multi-database significantly increases DevOps complexity. Only use if required by compliance.

## Testing

```php
use App\Models\Tenant;

class DocumentTest extends TestCase
{
    public function test_documents_are_scoped_to_tenant()
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();

        tenantxi()->initialize($tenant1);
        $doc1 = Document::create(['title' => 'Doc 1']);
        tenantxi()->end();

        tenantxi()->initialize($tenant2);
        $doc2 = Document::create(['title' => 'Doc 2']);

        // Only sees tenant2's documents
        $this->assertCount(1, Document::all());
        $this->assertEquals('Doc 2', Document::first()->title);

        tenantxi()->end();
    }
}
```

## Helpers Reference

| Helper | Description |
|--------|-------------|
| `tenantxi()` | Get the TenantService instance |
| `tenant()` | Get the current tenant model |
| `tenant_id()` | Get the current tenant ID |
| `tenant_cache()` | Get tenant-scoped cache |
| `tenant_storage()` | Get tenant-scoped storage |
| `tenant_setting($key, $default)` | Get a tenant setting |
| `tenant_context()` | Get the TenantContextService |

## License

MIT License. See [LICENSE](LICENSE) for details.
