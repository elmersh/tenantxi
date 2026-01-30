<?php

namespace Tenantxi;

use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Tenantxi\Bootstrappers\QueueBootstrapper;
use Tenantxi\Console\Commands\InstallCommand;
use Tenantxi\Console\Commands\MakeTenantMigrationCommand;
use Tenantxi\Console\Commands\TenantCreateCommand;
use Tenantxi\Console\Commands\TenantImpersonateCommand;
use Tenantxi\Console\Commands\TenantListCommand;
use Tenantxi\Impersonation\TenantImpersonation;
use Tenantxi\Services\TenantContextService;
use Tenantxi\Services\TenantService;

class TenantxiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/tenantxi.php', 'tenantxi');

        $this->app->singleton('tenantxi', function ($app) {
            return new TenantService();
        });

        $this->app->singleton(TenantService::class, function ($app) {
            return $app->make('tenantxi');
        });

        $this->app->singleton(TenantContextService::class);

        $this->app->singleton(TenantImpersonation::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/tenantxi.php' => config_path('tenantxi.php'),
        ], 'tenantxi-config');

        $this->publishes([
            __DIR__ . '/../database/migrations/' => database_path('migrations'),
        ], 'tenantxi-migrations');

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
                MakeTenantMigrationCommand::class,
                TenantListCommand::class,
                TenantCreateCommand::class,
                TenantImpersonateCommand::class,
            ]);
        }

        $this->registerRoutes();
        $this->registerQueueListener();
    }

    protected function registerRoutes(): void
    {
        if (!config('tenantxi.routes.enabled', true)) {
            return;
        }

        Route::group([
            'prefix' => config('tenantxi.routes.prefix', 'tenantxi'),
            'middleware' => config('tenantxi.routes.middleware', ['web']),
        ], function () {
            Route::get('/impersonate/{token}', function (string $token) {
                return app(TenantImpersonation::class)->makeImpersonationResponse($token);
            })->name('tenantxi.impersonate');

            Route::post('/impersonate/stop', function () {
                return app(TenantImpersonation::class)->stopImpersonating();
            })->name('tenantxi.impersonate.stop');
        });
    }

    protected function registerQueueListener(): void
    {
        if (!config('tenantxi.queue.tenant_aware', true)) {
            return;
        }

        Event::listen(JobProcessing::class, function (JobProcessing $event) {
            $payload = $event->job->payload();
            QueueBootstrapper::restoreTenantForJob($payload);
        });
    }
}
