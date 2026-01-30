<?php

namespace Tenantxi\Traits;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tenantxi\Scopes\TenantScope;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function ($model) {
            if (!$model->{$model->getTenantColumnName()} && $tenant = tenantxi()->current()) {
                $model->{$model->getTenantColumnName()} = $tenant->getTenantKey();
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(
            config('tenantxi.tenant_model'),
            $this->getTenantColumnName()
        );
    }

    public function getTenantColumnName(): string
    {
        return $this->tenantColumn ?? config('tenantxi.database.tenant_column', 'tenant_id');
    }

    public function scopeWithoutTenant($query)
    {
        return $query->withoutGlobalScope(TenantScope::class);
    }

    public function scopeForTenant($query, $tenantId)
    {
        return $query->withoutGlobalScope(TenantScope::class)
            ->where($this->getTable() . '.' . $this->getTenantColumnName(), $tenantId);
    }

    public function scopeForAllTenants($query)
    {
        return $query->withoutGlobalScope(TenantScope::class);
    }

    public function qualifyTenantColumn(): string
    {
        return $this->getTable() . '.' . $this->getTenantColumnName();
    }
}
