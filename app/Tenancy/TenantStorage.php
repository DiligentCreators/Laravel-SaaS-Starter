<?php

namespace App\Tenancy;

use App\Exceptions\MissingTenantContextException;

class TenantStorage
{
    public function __construct(private TenantContext $context) {}

    /**
     * Prefix a storage path with the current tenant.
     */
    public function path(string $path = ''): string
    {
        $prefix = 'tenants/'.$this->tenantId();

        $path = trim($path, '/');

        return $path === '' ? $prefix : $prefix.'/'.$path;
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
