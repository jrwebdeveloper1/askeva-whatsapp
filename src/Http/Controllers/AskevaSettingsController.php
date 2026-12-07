<?php

namespace Askeva\WhatsApp\Http\Controllers;

use Askeva\WhatsApp\Contracts\TenantResolverInterface;
use Askeva\WhatsApp\Models\AskevaAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;

class AskevaSettingsController extends Controller
{
    public function edit()
    {
        $tenantId = $this->resolveTenantIdOrFail();
        $account = $this->getOrCreateAccount($tenantId);

        $webhookUrl = route('askeva.webhook.tenant.handle', ['tenantKey' => $account->webhook_key]);

        return view('askeva::settings', [
            'account' => $account,
            'webhookUrl' => $webhookUrl,
            'defaultBaseUrl' => config('askeva.base_url'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $tenantId = $this->resolveTenantIdOrFail();
        $account = $this->getOrCreateAccount($tenantId);

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'token' => ['nullable', 'string'],
            'base_url' => ['nullable', 'url', 'max:255'],
            'business_phone_number_id' => ['nullable', 'string', 'max:50'],
            'display_phone_number' => ['nullable', 'string', 'max:20'],
            'webhook_verify_token' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $account->name = $validated['name'] ?? $account->name;
        $account->base_url = $validated['base_url'] ?: null;
        $account->business_phone_number_id = $validated['business_phone_number_id'] ?? null;
        $account->display_phone_number = $validated['display_phone_number'] ?? null;
        $account->is_active = $request->boolean('is_active');

        if (!empty($validated['token'])) {
            $account->token = $validated['token'];
        }

        if (!empty($validated['webhook_verify_token'])) {
            $account->webhook_verify_token = $validated['webhook_verify_token'];
        }

        $account->save();

        return redirect()
            ->route('askeva.settings.edit')
            ->with('askeva_status', 'WhatsApp configuration saved successfully.');
    }

    public function regenerateKey(): RedirectResponse
    {
        $tenantId = $this->resolveTenantIdOrFail();
        $account = $this->getOrCreateAccount($tenantId);

        $account->webhook_key = Str::random(32);
        $account->save();

        return redirect()
            ->route('askeva.settings.edit')
            ->with('askeva_status', 'Webhook URL key regenerated. Update the URL in your Meta/AskEva dashboard.');
    }

    protected function getOrCreateAccount(int|string $tenantId): AskevaAccount
    {
        $modelClass = config('askeva.multi_tenancy.account_model', AskevaAccount::class);
        $tenantColumn = config('askeva.multi_tenancy.tenant_column', 'tenant_id');

        return $modelClass::firstOrCreate(
            [$tenantColumn => $tenantId],
            ['is_active' => true]
        );
    }

    protected function resolveTenantIdOrFail(): int|string
    {
        $resolver = config('askeva.multi_tenancy.resolver');
        $tenantId = null;

        if (is_callable($resolver)) {
            $tenantId = $resolver();
        } elseif (is_string($resolver) && class_exists($resolver)) {
            $instance = app($resolver);
            if ($instance instanceof TenantResolverInterface) {
                $tenantId = $instance->resolve();
            }
        } elseif (app()->bound(TenantResolverInterface::class)) {
            $tenantId = app(TenantResolverInterface::class)->resolve();
        }

        if ($tenantId === null) {
            abort(403, 'Unable to resolve active tenant for AskEva WhatsApp configuration.');
        }

        return $tenantId;
    }
}
