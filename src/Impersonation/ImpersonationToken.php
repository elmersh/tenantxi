<?php

namespace Tenantxi\Impersonation;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class ImpersonationToken extends Model
{
    use HasUuids;

    protected $table = 'tenant_impersonation_tokens';

    protected $fillable = [
        'token',
        'tenant_id',
        'initiated_by',
        'redirect_url',
        'expires_at',
        'used_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
    ];

    public function tenant()
    {
        return $this->belongsTo(config('tenantxi.tenant_model'), 'tenant_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isUsed(): bool
    {
        return $this->used_at !== null;
    }

    public function isValid(): bool
    {
        return !$this->isExpired() && !$this->isUsed();
    }

    public function markAsUsed(): self
    {
        $this->used_at = now();
        $this->save();

        return $this;
    }

    public static function generate(string $tenantId, ?string $redirectUrl = null, ?string $initiatedBy = null): self
    {
        $ttl = config('tenantxi.impersonation.ttl', 60);

        return static::create([
            'token' => bin2hex(random_bytes(32)),
            'tenant_id' => $tenantId,
            'initiated_by' => $initiatedBy,
            'redirect_url' => $redirectUrl ?? config('tenantxi.impersonation.redirect', '/'),
            'expires_at' => now()->addSeconds($ttl),
        ]);
    }

    public static function findByToken(string $token): ?self
    {
        return static::where('token', $token)->first();
    }

    public static function cleanupExpired(): int
    {
        return static::where('expires_at', '<', now())
            ->orWhereNotNull('used_at')
            ->where('created_at', '<', now()->subDay())
            ->delete();
    }
}
