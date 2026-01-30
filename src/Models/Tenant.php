<?php

namespace Tenantxi\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Tenantxi\Models\Contracts\TenantContract;
use Tenantxi\Traits\HasTenantSettings;

class Tenant extends Model implements TenantContract
{
    use HasUuids, HasTenantSettings;

    protected $table = 'tenants';

    protected $fillable = [
        'name',
        'slug',
        'domain',
        'api_key',
        'settings',
        'plan',
        'is_active',
    ];

    protected $casts = [
        'settings' => 'array',
        'is_active' => 'boolean',
    ];

    protected $hidden = [
        'api_key',
    ];

    public function getTenantKey(): string|int
    {
        return $this->getKey();
    }

    public function getTenantKeyName(): string
    {
        return $this->getKeyName();
    }

    public function isActive(): bool
    {
        return $this->is_active ?? true;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByApiKey($query, string $apiKey)
    {
        return $query->where('api_key', $apiKey);
    }

    public function scopeByDomain($query, string $domain)
    {
        return $query->where('domain', $domain);
    }

    public function scopeBySlug($query, string $slug)
    {
        return $query->where('slug', $slug);
    }

    public static function generateApiKey(): string
    {
        return 'txi_' . bin2hex(random_bytes(32));
    }

    public function regenerateApiKey(): self
    {
        $this->api_key = static::generateApiKey();
        $this->save();

        return $this;
    }

    public function getPlanLimit(string $key, mixed $default = null): mixed
    {
        return $this->getSetting("plan_limits.{$key}", $default);
    }
}
