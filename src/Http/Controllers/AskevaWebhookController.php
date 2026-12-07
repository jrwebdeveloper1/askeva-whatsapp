<?php

namespace Askeva\WhatsApp\Http\Controllers;

use Askeva\WhatsApp\Contracts\AskevaTenantAccount;
use Askeva\WhatsApp\Events\AskevaWebhookReceived;
use Askeva\WhatsApp\Models\AskevaAccount;
use Askeva\WhatsApp\Models\AskevaWebhook;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;

class AskevaWebhookController extends Controller
{
    /**
     * Verify the webhook challenge from WhatsApp.
     */
    public function verify(Request $request, ?string $tenantKey = null)
    {
        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        if ($tenantKey !== null) {
            $account = $this->findAccountByWebhookKey($tenantKey);
            if (!$account) {
                return response('Forbidden', 403);
            }
            $verifyToken = $account->getWebhookVerifyToken() ?: $account->getAskevaToken();
        } else {
            $verifyToken = config('askeva.webhook_verify_token', config('askeva.token'));
        }

        if ($mode === 'subscribe' && !empty($verifyToken) && hash_equals((string) $verifyToken, (string) $token)) {
            return response($challenge, 200);
        }

        return response('Forbidden', 403);
    }

    /**
     * Handle incoming webhook requests.
     */
    public function handle(Request $request, ?string $tenantKey = null)
    {
        try {
            $payload = $request->all();

            // WhatsApp Cloud API typically has entry[0].changes[0].value
            $value = $payload['entry'][0]['changes'][0]['value'] ?? null;
            $metadata = $value['metadata'] ?? null;
            $phoneNumberId = $metadata['phone_number_id'] ?? null;

            $tenantId = $this->resolveTenantId($tenantKey, $phoneNumberId);
            if ($tenantKey !== null && $tenantId === null) {
                Log::warning('Askeva Webhook rejected: invalid or inactive tenantKey.', [
                    'tenant_key' => $tenantKey,
                ]);
                return response()->json(['error' => 'Invalid tenant webhook key'], 404);
            }

            if ($value && isset($value['messages'][0])) {
                $message = $value['messages'][0];
                $contact = $value['contacts'][0] ?? null;

                $webhook = AskevaWebhook::create([
                    'tenant_id' => $tenantId,
                    'message_id' => $message['id'] ?? 'unknown',
                    'from_wa_id' => $message['from'] ?? 'unknown',
                    'from_name' => $contact['profile']['name'] ?? null,
                    'business_phone_number_id' => $phoneNumberId ?? 'unknown',
                    'display_phone_number' => $metadata['display_phone_number'] ?? null,
                    'body' => $message['text']['body'] ?? json_encode($message),
                    'raw_payload' => $payload,
                    'received_at' => now(),
                ]);
            } else {
                // Status update or non-message webhook payload
                $webhook = AskevaWebhook::create([
                    'tenant_id' => $tenantId,
                    'message_id' => 'status-update-' . time(),
                    'from_wa_id' => 'unknown',
                    'from_name' => null,
                    'business_phone_number_id' => $phoneNumberId ?? 'unknown',
                    'display_phone_number' => $metadata['display_phone_number'] ?? null,
                    'body' => 'Non-message webhook payload (e.g., status update)',
                    'raw_payload' => $payload,
                    'received_at' => now(),
                ]);
            }

            event(new AskevaWebhookReceived($webhook, $tenantId, $payload));

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::error('Error processing Askeva Webhook: ' . $e->getMessage());
            return response()->json(['error' => 'Server error'], 500);
        }
    }

    protected function resolveTenantId(?string $tenantKey, ?string $phoneNumberId): int|string|null
    {
        if ($tenantKey !== null) {
            return $this->findAccountByWebhookKey($tenantKey)?->getTenantId();
        }

        if (config('askeva.multi_tenancy.enabled', false) && !empty($phoneNumberId)) {
            $modelClass = config('askeva.multi_tenancy.account_model', AskevaAccount::class);

            /** @var AskevaTenantAccount|null $account */
            $account = $modelClass::query()
                ->where('business_phone_number_id', $phoneNumberId)
                ->where('is_active', true)
                ->first();

            return $account?->getTenantId();
        }

        return null;
    }

    protected function findAccountByWebhookKey(string $tenantKey): ?AskevaTenantAccount
    {
        $modelClass = config('askeva.multi_tenancy.account_model', AskevaAccount::class);

        return $modelClass::query()
            ->where('webhook_key', $tenantKey)
            ->where('is_active', true)
            ->first();
    }
}
