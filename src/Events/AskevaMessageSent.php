<?php

namespace Askeva\WhatsApp\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AskevaMessageSent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public int|string|null $tenantId,
        public array $payload,
        public array $response
    ) {
    }
}
