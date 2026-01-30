<?php

namespace Tenantxi\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

class MakeTenantMigrationCommand extends Command
{
    protected $signature = 'tenantxi:migration
                            {name : The name of the migration}
                            {--create= : The table to be created}
                            {--table= : The table to migrate}';

    protected $description = 'Create a new tenant-aware migration file';

    public function handle(): int
    {
        $name = Str::snake(trim($this->argument('name')));
        $table = $this->option('create') ?: $this->option('table');

        if (!$table) {
            // Try to guess table name from migration name
            if (preg_match('/^create_(\w+)_table$/', $name, $matches)) {
                $table = $matches[1];
            } else {
                $this->error('Please provide --create=table_name or --table=table_name');
                return self::FAILURE;
            }
        }

        $isCreate = (bool) $this->option('create') || Str::startsWith($name, 'create_');

        $stub = $isCreate ? $this->getCreateStub($table) : $this->getUpdateStub($table);

        $filename = date('Y_m_d_His') . '_' . $name . '.php';
        $path = database_path('migrations/' . $filename);

        file_put_contents($path, $stub);

        $this->components->info("Migration [{$filename}] created successfully.");
        $this->newLine();
        $this->line("  <comment>Don't forget to add the BelongsToTenant trait to your model:</comment>");
        $this->line("  use Tenantxi\\Traits\\BelongsToTenant;");

        return self::SUCCESS;
    }

    protected function getCreateStub(string $table): string
    {
        $className = 'Create' . Str::studly($table) . 'Table';

        return <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('{$table}', function (Blueprint \$table) {
            \$table->uuid('id')->primary();
            \$table->uuid('tenant_id');

            // Add your columns here
            \$table->string('name');

            \$table->timestamps();

            \$table->foreign('tenant_id')
                ->references('id')
                ->on('tenants')
                ->onDelete('cascade');

            \$table->index('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('{$table}');
    }
};
PHP;
    }

    protected function getUpdateStub(string $table): string
    {
        return <<<PHP
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('{$table}', function (Blueprint \$table) {
            \$table->uuid('tenant_id')->after('id');

            \$table->foreign('tenant_id')
                ->references('id')
                ->on('tenants')
                ->onDelete('cascade');

            \$table->index('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::table('{$table}', function (Blueprint \$table) {
            \$table->dropForeign(['{$table}_tenant_id_foreign']);
            \$table->dropColumn('tenant_id');
        });
    }
};
PHP;
    }
}
