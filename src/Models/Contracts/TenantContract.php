<?php

namespace Tenantxi\Models\Contracts;

interface TenantContract
{
    public function getTenantKey(): string|int;

    public function getTenantKeyName(): string;

    public function isActive(): bool;

    public function getSettings(): array;

    public function getSetting(string $key, mixed $default = null): mixed;
}
