<?php

namespace Tenantxi\Bootstrappers;

use Illuminate\Support\Facades\Storage;
use Tenantxi\Models\Contracts\TenantContract;

class FilesystemBootstrapper implements TenancyBootstrapper
{
    protected ?string $originalRoot = null;

    public function bootstrap(TenantContract $tenant): void
    {
        $disk = config('tenantxi.filesystem.disk', 'local');
        $pathPrefix = config('tenantxi.filesystem.path_prefix', 'tenants');

        $this->originalRoot = config("filesystems.disks.{$disk}.root");

        $tenantPath = $pathPrefix . DIRECTORY_SEPARATOR . $tenant->getTenantKey();

        if (config('tenantxi.filesystem.root_override', true)) {
            $newRoot = storage_path('app' . DIRECTORY_SEPARATOR . $tenantPath);
            config(["filesystems.disks.{$disk}.root" => $newRoot]);

            // Clear the disk instance to force recreation
            Storage::forgetDisk($disk);
        }

        // Register tenant disk alias
        app()->singleton('filesystem.tenant', function () use ($disk) {
            return Storage::disk($disk);
        });
    }

    public function revert(): void
    {
        if ($this->originalRoot !== null) {
            $disk = config('tenantxi.filesystem.disk', 'local');
            config(["filesystems.disks.{$disk}.root" => $this->originalRoot]);
            Storage::forgetDisk($disk);
            $this->originalRoot = null;
        }

        app()->forgetInstance('filesystem.tenant');
    }
}
