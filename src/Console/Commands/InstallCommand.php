<?php

namespace Tenantxi\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class InstallCommand extends Command
{
    protected $signature = 'tenantxi:install
                            {--force : Overwrite existing files}';

    protected $description = 'Install TenantXI package';

    public function handle(): int
    {
        $this->info('Installing TenantXI...');
        $this->newLine();

        $this->publishConfig();
        $this->publishMigrations();
        $this->createTenantModel();
        $this->updateAppServiceProvider();

        $this->newLine();
        $this->info('TenantXI installed successfully!');
        $this->newLine();

        $this->showNextSteps();

        return self::SUCCESS;
    }

    protected function publishConfig(): void
    {
        $this->components->task('Publishing configuration', function () {
            $this->callSilently('vendor:publish', [
                '--provider' => 'Tenantxi\TenantxiServiceProvider',
                '--tag' => 'tenantxi-config',
                '--force' => $this->option('force'),
            ]);
        });
    }

    protected function publishMigrations(): void
    {
        $this->components->task('Publishing migrations', function () {
            $this->callSilently('vendor:publish', [
                '--provider' => 'Tenantxi\TenantxiServiceProvider',
                '--tag' => 'tenantxi-migrations',
                '--force' => $this->option('force'),
            ]);
        });
    }

    protected function createTenantModel(): void
    {
        $modelPath = app_path('Models/Tenant.php');

        if (File::exists($modelPath) && !$this->option('force')) {
            $this->components->warn('Tenant model already exists. Use --force to overwrite.');
            return;
        }

        $this->components->task('Creating Tenant model', function () use ($modelPath) {
            $stub = <<<'PHP'
<?php

namespace App\Models;

use Tenantxi\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant
{
    // Add your custom tenant methods and relationships here
}
PHP;

            File::ensureDirectoryExists(dirname($modelPath));
            File::put($modelPath, $stub);
        });
    }

    protected function updateAppServiceProvider(): void
    {
        $providerPath = app_path('Providers/AppServiceProvider.php');

        if (!File::exists($providerPath)) {
            return;
        }

        $content = File::get($providerPath);

        // Check if already configured
        if (str_contains($content, 'tenantxi.tenant_model')) {
            $this->components->info('AppServiceProvider already configured.');
            return;
        }

        $this->components->task('Updating AppServiceProvider', function () use ($providerPath, $content) {
            // Add config binding in boot method
            $bootMethod = "public function boot(): void\n    {";
            $configCode = "public function boot(): void\n    {\n        // Use custom Tenant model\n        config(['tenantxi.tenant_model' => \App\Models\Tenant::class]);";

            if (str_contains($content, $bootMethod)) {
                $content = str_replace($bootMethod, $configCode, $content);
                File::put($providerPath, $content);
            }
        });
    }

    protected function showNextSteps(): void
    {
        $this->components->info('Next steps:');
        $this->newLine();

        $this->line('  1. Run migrations:');
        $this->line('     <comment>php artisan migrate</comment>');
        $this->newLine();

        $this->line('  2. Add tenant_id to your models that need tenant isolation:');
        $this->line('     <comment>$table->uuid(\'tenant_id\');</comment>');
        $this->newLine();

        $this->line('  3. Use the BelongsToTenant trait in your models:');
        $this->line('     <comment>use Tenantxi\Traits\BelongsToTenant;</comment>');
        $this->newLine();

        $this->line('  4. Add middleware to your API routes:');
        $this->line('     <comment>ResolveTenant::class, InitializeTenancy::class, EnsureTenantActive::class</comment>');
        $this->newLine();

        $this->line('  5. Create your first tenant:');
        $this->line('     <comment>php artisan tenantxi:create "My Company"</comment>');
        $this->newLine();

        $this->line('  Documentation: <href=https://github.com/tenantxi/tenantxi>https://github.com/tenantxi/tenantxi</>');
    }
}
