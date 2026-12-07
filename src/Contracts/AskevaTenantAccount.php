<?php

namespace Askeva\WhatsApp\Contracts;

interface AskevaTenantAccount
{
    /**
     * Get the tenant identifier associated with this account.
     *
     * @return int|string|null
     */
    public function getTenantId(): int|string|null;

    /**
     * Get the AskEva API token for this tenant.
     *
     * @return string|null
     */
    public function getAskevaToken(): ?string;

    /**
     * Get the optional custom AskEva API base URL for this tenant.
     *
     * @return string|null
     */
    public function getAskevaBaseUrl(): ?string;

    /**
     * Get the webhook verify token for this tenant.
     *
     * @return string|null
     */
    public function getWebhookVerifyToken(): ?string;

    /**
     * Get the unique webhook key for per-tenant webhook routing.
     *
     * @return string|null
     */
    public function getWebhookKey(): ?string;
}
