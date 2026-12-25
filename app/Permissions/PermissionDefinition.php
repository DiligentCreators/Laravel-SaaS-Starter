<?php

namespace App\Permissions;

readonly class PermissionDefinition
{
    /**
     * @param  'view'|'create'|'edit'|'delete'|'custom'  $action
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $resource,
        public string $resourceLabel,
        public string $action,
        public string $group,
        public string $groupLabel,
        public ?string $module = null,
        public ?string $resourceDescription = null,
    ) {}

    /**
     * @return array{
     *     key: string,
     *     label: string,
     *     resource: string,
     *     resourceLabel: string,
     *     action: string,
     *     group: string,
     *     groupLabel: string,
     *     module: string|null,
     *     resourceDescription: string|null
     * }
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'resource' => $this->resource,
            'resourceLabel' => $this->resourceLabel,
            'action' => $this->action,
            'group' => $this->group,
            'groupLabel' => $this->groupLabel,
            'module' => $this->module,
            'resourceDescription' => $this->resourceDescription,
        ];
    }
}
