<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Tenant Model
    |--------------------------------------------------------------------------
    |
    | The model that represents a tenant in your application.
    |
    */
    'tenant_model' => \Tenantxi\Models\Tenant::class,

    /*
    |--------------------------------------------------------------------------
    | Tenant Resolvers
    |--------------------------------------------------------------------------
    |
    | These resolvers will be used to identify the current tenant.
    | They are executed in order until one returns a tenant.
    |
    */
    'resolvers' => [
        \Tenantxi\Resolvers\ApiKeyResolver::class,
        \Tenantxi\Resolvers\HeaderResolver::class,
        // \Tenantxi\Resolvers\SubdomainResolver::class,
        // \Tenantxi\Resolvers\PathResolver::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Tenancy Bootstrappers
    |--------------------------------------------------------------------------
    |
    | These bootstrappers set up the tenant context (cache, queue, filesystem, etc).
    |
    */
    'bootstrappers' => [
        \Tenantxi\Bootstrappers\CacheBootstrapper::class,
        \Tenantxi\Bootstrappers\QueueBootstrapper::class,
        \Tenantxi\Bootstrappers\FilesystemBootstrapper::class,
        // \Tenantxi\Bootstrappers\RedisBootstrapper::class,
        // \Tenantxi\Bootstrappers\DatabaseBootstrapper::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Header Configuration
    |--------------------------------------------------------------------------
    */
    'header' => [
        'name' => 'X-Tenant-ID',
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Configuration
    |--------------------------------------------------------------------------
    */
    'cache' => [
        'store' => env('TENANTXI_CACHE_STORE', 'redis'),
        'use_tags' => env('TENANTXI_CACHE_USE_TAGS', true),
        'prefix' => 'tenant_',
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue Configuration
    |--------------------------------------------------------------------------
    */
    'queue' => [
        'tenant_aware' => true,
        'payload_key' => 'tenant_id',
    ],

    /*
    |--------------------------------------------------------------------------
    | Filesystem Configuration
    |--------------------------------------------------------------------------
    */
    'filesystem' => [
        'disk' => 'local',
        'root_override' => true,
        'path_prefix' => 'tenants',
    ],

    /*
    |--------------------------------------------------------------------------
    | Impersonation Configuration
    |--------------------------------------------------------------------------
    */
    'impersonation' => [
        'enabled' => true,
        'ttl' => 60, // seconds
        'redirect' => '/',
        'audit' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Configuration
    |--------------------------------------------------------------------------
    */
    'database' => [
        'tenant_column' => 'tenant_id',
        'multi_database' => false,
        'manager' => null,
        'template_connection' => 'tenant_template',
    ],

    /*
    |--------------------------------------------------------------------------
    | Routes Configuration
    |--------------------------------------------------------------------------
    */
    'routes' => [
        'enabled' => true,
        'prefix' => 'tenantxi',
        'middleware' => ['web'],
    ],
];
