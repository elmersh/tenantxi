<?php

namespace Tenantxi\Traits;

use Illuminate\Support\Arr;

trait HasTenantSettings
{
    public function getSettings(): array
    {
        return $this->settings ?? [];
    }

    public function getSetting(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->getSettings(), $key, $default);
    }

    public function setSetting(string $key, mixed $value): self
    {
        $settings = $this->getSettings();
        Arr::set($settings, $key, $value);
        $this->settings = $settings;
        $this->save();

        return $this;
    }

    public function setSettings(array $settings): self
    {
        $this->settings = array_merge($this->getSettings(), $settings);
        $this->save();

        return $this;
    }

    public function removeSetting(string $key): self
    {
        $settings = $this->getSettings();
        Arr::forget($settings, $key);
        $this->settings = $settings;
        $this->save();

        return $this;
    }

    public function hasSetting(string $key): bool
    {
        return Arr::has($this->getSettings(), $key);
    }
}
