<?php

namespace App\Permissions;

use App\Models\Team;
use App\Modules\ModuleManager;
use App\Modules\ModuleRegistry;

class PermissionRegistry
{
    public function __construct(
        private ModuleRegistry $modules,
        private ModuleManager $moduleManager,
    ) {}

    /**
     * Get every registered permission definition.
     *
     * @return list<PermissionDefinition>
     */
    public function all(): array
    {
        return [
            ...$this->core(),
            ...$this->modulePermissions(),
        ];
    }

    /**
     * Get every registered permission key.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        return array_map(fn (PermissionDefinition $permission) => $permission->key, $this->all());
    }

    /**
     * Determine whether a permission key is registered.
     */
    public function has(string $key): bool
    {
        return in_array($key, $this->keys(), true);
    }

    /**
     * Find a permission definition by key.
     */
    public function get(string $key): ?PermissionDefinition
    {
        foreach ($this->all() as $permission) {
            if ($permission->key === $key) {
                return $permission;
            }
        }

        return null;
    }

    /**
     * Permission groups visible for a workspace, hiding disabled modules.
     *
     * @return list<array{
     *     key: string,
     *     label: string,
     *     module: string|null,
     *     resources: list<array{
     *         key: string,
     *         label: string,
     *         description: string|null,
     *         permissions: list<array<string, mixed>>
     *     }>
     * }>
     */
    public function groupsFor(?Team $team, bool $includeDisabledModules = false): array
    {
        $groups = [];

        foreach ($this->all() as $permission) {
            if (
                ! $includeDisabledModules
                && $permission->module !== null
                && ! $this->moduleManager->enabledFor($team, $permission->module)
            ) {
                continue;
            }

            $groups[$permission->group] ??= [
                'key' => $permission->group,
                'label' => $permission->groupLabel,
                'module' => $permission->module,
                'resources' => [],
            ];

            $groups[$permission->group]['resources'][$permission->resource] ??= [
                'key' => $permission->resource,
                'label' => $permission->resourceLabel,
                'description' => $permission->resourceDescription,
                'permissions' => [],
            ];

            $groups[$permission->group]['resources'][$permission->resource]['permissions'][] = $permission->toArray();
        }

        return array_values(array_map(function (array $group): array {
            $group['resources'] = array_values($group['resources']);

            return $group;
        }, $groups));
    }

    /**
     * Core workspace permissions that are not owned by a feature module.
     *
     * @return list<PermissionDefinition>
     */
    public function core(): array
    {
        return [
            $this->define('members.view', 'View team members', 'members', 'Team members', 'view', 'core', 'Core & Team', description: 'See who belongs to this workspace.'),
            $this->define('members.create', 'Invite members', 'members', 'Team members', 'create', 'core', 'Core & Team'),
            $this->define('members.edit', 'Edit members', 'members', 'Team members', 'edit', 'core', 'Core & Team'),
            $this->define('members.delete', 'Remove members', 'members', 'Team members', 'delete', 'core', 'Core & Team'),
            $this->define('invitations.view', 'View invitations', 'invitations', 'Invitations', 'view', 'core', 'Core & Team'),
            $this->define('invitations.create', 'Send invitations', 'invitations', 'Invitations', 'create', 'core', 'Core & Team'),
            $this->define('invitations.delete', 'Cancel invitations', 'invitations', 'Invitations', 'delete', 'core', 'Core & Team'),
            $this->define('roles.view', 'View roles', 'roles', 'Roles & permissions', 'view', 'core', 'Core & Team'),
            $this->define('roles.manage', 'Manage roles', 'roles', 'Roles & permissions', 'edit', 'core', 'Core & Team'),
            $this->define('team.update', 'Update workspace name', 'team', 'Workspace', 'edit', 'core', 'Core & Team'),
            $this->define('team.delete', 'Delete workspace', 'team', 'Workspace', 'delete', 'core', 'Core & Team'),
            $this->define('settings.view', 'View workspace settings', 'settings', 'Workspace settings', 'view', 'core', 'Core & Team'),
            $this->define('settings.edit', 'Edit workspace settings', 'settings', 'Workspace settings', 'edit', 'core', 'Core & Team'),
            $this->define('modules.view', 'View workspace modules', 'modules', 'Workspace modules', 'view', 'core', 'Core & Team'),
            $this->define('modules.manage', 'Manage workspace modules', 'modules', 'Workspace modules', 'edit', 'core', 'Core & Team'),
            $this->define('email-logs.view', 'View workspace email logs', 'email-logs', 'Workspace email logs', 'view', 'core', 'Core & Team'),
        ];
    }

    /**
     * Map a legacy TeamPermission value to a registry key.
     */
    public function keyForLegacyPermission(string $legacy): string
    {
        return match ($legacy) {
            'team:update' => 'team.update',
            'team:delete' => 'team.delete',
            'member:add' => 'members.create',
            'member:update' => 'members.edit',
            'member:remove' => 'members.delete',
            'invitation:create' => 'invitations.create',
            'invitation:cancel' => 'invitations.delete',
            default => $legacy,
        };
    }

    /**
     * Permissions declared by feature modules.
     *
     * @return list<PermissionDefinition>
     */
    private function modulePermissions(): array
    {
        $permissions = [];

        foreach ($this->modules->all() as $module) {
            foreach ($module->permissions() as $permission) {
                $permissions[] = $permission;
            }
        }

        return $permissions;
    }

    /**
     * Build a permission definition.
     *
     * @param  'view'|'create'|'edit'|'delete'|'custom'  $action
     */
    private function define(
        string $key,
        string $label,
        string $resource,
        string $resourceLabel,
        string $action,
        string $group,
        string $groupLabel,
        ?string $module = null,
        ?string $description = null,
    ): PermissionDefinition {
        return new PermissionDefinition(
            key: $key,
            label: $label,
            resource: $resource,
            resourceLabel: $resourceLabel,
            action: $action,
            group: $group,
            groupLabel: $groupLabel,
            module: $module,
            resourceDescription: $description,
        );
    }
}
