<?php

namespace App\Modules;

use App\Modules\Contracts\SaasModule;
use App\Permissions\PermissionDefinition;

abstract class Module implements SaasModule
{
    /**
     * Determine whether Central cannot turn this module off.
     */
    public function locked(): bool
    {
        return false;
    }

    /**
     * Permission definitions this module contributes to the workspace matrix.
     *
     * @return list<PermissionDefinition>
     */
    public function permissions(): array
    {
        return [];
    }

    /**
     * Build a module permission definition.
     *
     * @param  'view'|'create'|'edit'|'delete'|'custom'  $action
     */
    protected function permission(
        string $key,
        string $label,
        string $resource,
        string $resourceLabel,
        string $action,
        ?string $resourceDescription = null,
    ): PermissionDefinition {
        return new PermissionDefinition(
            key: $key,
            label: $label,
            resource: $resource,
            resourceLabel: $resourceLabel,
            action: $action,
            group: $this->key(),
            groupLabel: $this->name(),
            module: $this->key(),
            resourceDescription: $resourceDescription,
        );
    }
}
