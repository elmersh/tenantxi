<?php

namespace Tenantxi\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $tenant = tenantxi()->current();

        if ($tenant) {
            $column = method_exists($model, 'getTenantColumnName')
                ? $model->getTenantColumnName()
                : config('tenantxi.database.tenant_column', 'tenant_id');

            $builder->where(
                $model->getTable() . '.' . $column,
                $tenant->getTenantKey()
            );
        }
    }

    public function extend(Builder $builder): void
    {
        $builder->macro('withoutTenantScope', function (Builder $builder) {
            return $builder->withoutGlobalScope(static::class);
        });

        $builder->macro('forTenant', function (Builder $builder, $tenantId) {
            return $builder->withoutGlobalScope(static::class)
                ->where($builder->getModel()->getTable() . '.tenant_id', $tenantId);
        });
    }
}
