<?php

namespace Askeva\WhatsApp\Events;

use Askeva\WhatsApp\Models\AskevaWebhook;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AskevaWebhookReceived
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public AskevaWebhook $webhook,
        public int|string|null $tenantId,
        public array $payload
    ) {
    }
}
