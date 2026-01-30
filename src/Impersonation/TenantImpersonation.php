<?php

namespace Tenantxi\Impersonation;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Tenantxi\Events\ImpersonationStarted;
use Tenantxi\Exceptions\ImpersonationException;
use Tenantxi\Models\Contracts\TenantContract;

class TenantImpersonation
{
    public function impersonate(TenantContract $tenant, ?string $redirectUrl = null, ?string $initiatedBy = null): ImpersonationToken
    {
        if (!config('tenantxi.impersonation.enabled', true)) {
            throw new ImpersonationException('Impersonation is disabled.');
        }

        $token = ImpersonationToken::generate(
            $tenant->getTenantKey(),
            $redirectUrl,
            $initiatedBy
        );

        if (config('tenantxi.impersonation.audit', true)) {
            Log::channel(config('tenantxi.impersonation.log_channel', 'stack'))->info('Impersonation token generated', [
                'tenant_id' => $tenant->getTenantKey(),
                'initiated_by' => $initiatedBy,
                'expires_at' => $token->expires_at->toIso8601String(),
            ]);
        }

        return $token;
    }

    public function getImpersonationUrl(ImpersonationToken $token): string
    {
        return route('tenantxi.impersonate', ['token' => $token->token]);
    }

    public function makeImpersonationResponse(string $tokenString): RedirectResponse
    {
        $token = ImpersonationToken::findByToken($tokenString);

        if (!$token) {
            throw new ImpersonationException('Impersonation token not found.');
        }

        if (!$token->isValid()) {
            throw new ImpersonationException('Impersonation token is expired or already used.');
        }

        $tenant = $token->tenant;

        if (!$tenant) {
            throw new ImpersonationException('Tenant not found.');
        }

        if (!$tenant->isActive()) {
            throw new ImpersonationException('Tenant account is inactive.');
        }

        $token->markAsUsed();

        tenantxi()->initialize($tenant);

        session([
            'tenantxi_impersonating' => true,
            'tenantxi_impersonation_tenant_id' => $tenant->getTenantKey(),
            'tenantxi_impersonation_initiated_by' => $token->initiated_by,
        ]);

        event(new ImpersonationStarted(
            $tenant,
            $token->initiated_by,
            $token->redirect_url
        ));

        if (config('tenantxi.impersonation.audit', true)) {
            Log::channel(config('tenantxi.impersonation.log_channel', 'stack'))->info('Impersonation started', [
                'tenant_id' => $tenant->getTenantKey(),
                'initiated_by' => $token->initiated_by,
            ]);
        }

        return redirect($token->redirect_url);
    }

    public function isImpersonating(): bool
    {
        return session('tenantxi_impersonating', false);
    }

    public function stopImpersonating(): RedirectResponse
    {
        $tenantId = session('tenantxi_impersonation_tenant_id');

        if (config('tenantxi.impersonation.audit', true) && $tenantId) {
            Log::channel(config('tenantxi.impersonation.log_channel', 'stack'))->info('Impersonation ended', [
                'tenant_id' => $tenantId,
                'initiated_by' => session('tenantxi_impersonation_initiated_by'),
            ]);
        }

        session()->forget([
            'tenantxi_impersonating',
            'tenantxi_impersonation_tenant_id',
            'tenantxi_impersonation_initiated_by',
        ]);

        tenantxi()->end();

        return redirect(config('tenantxi.impersonation.stop_redirect', '/'));
    }

    public function getInitiatedBy(): ?string
    {
        return session('tenantxi_impersonation_initiated_by');
    }
}
