# Changelog

All notable changes to TenantXI will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2024-01-30

### Added

- Initial release
- `BelongsToTenant` trait for automatic tenant scoping
- `TenantScope` global scope
- Tenant resolvers: `ApiKeyResolver`, `HeaderResolver`, `SubdomainResolver`, `PathResolver`
- Bootstrappers: `CacheBootstrapper`, `QueueBootstrapper`, `FilesystemBootstrapper`, `RedisBootstrapper`, `DatabaseBootstrapper`
- Middleware: `ResolveTenant`, `InitializeTenancy`, `EnsureTenantActive`
- Tenant impersonation with secure temporary tokens
- Artisan commands: `tenantxi:install`, `tenantxi:create`, `tenantxi:list`, `tenantxi:impersonate`
- Tenant settings (JSON column)
- Events: `TenantIdentified`, `TenancyInitialized`, `TenancyEnded`, `ImpersonationStarted`
- Helper functions: `tenantxi()`, `tenant()`, `tenant_id()`, `tenant_cache()`, `tenant_storage()`, `tenant_setting()`
- Support for Laravel 10.x, 11.x, and 12.x
