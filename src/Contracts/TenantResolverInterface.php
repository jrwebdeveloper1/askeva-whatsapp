<?php

namespace Askeva\WhatsApp\Contracts;

interface TenantResolverInterface
{
    /**
     * Resolve the current tenant ID from the host application.
     *
     * @return int|string|null
     */
    public function resolve(): int|string|null;
}
