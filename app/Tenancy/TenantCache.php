<?php

namespace App\Tenancy;

use App\Exceptions\MissingTenantContextException;

class TenantCache
{
    public function __construct(private TenantContext $context) {}

    /**
     * Prefix a cache key with the current tenant.
     */
    public function key(string $key): string
    {
        return 'tenant:'.$this->tenantId().':'.$key;
    }

    /**
     * Resolve the current tenant identifier or fail closed.
     */
    private function tenantId(): int
    {
        $tenantId = $this->context->id();

        if ($tenantId === null) {
            throw new MissingTenantContextException;
        }

        return $tenantId;
    }
}
