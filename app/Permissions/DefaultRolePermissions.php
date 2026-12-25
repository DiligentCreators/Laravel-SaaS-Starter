<?php

namespace App\Permissions;

use App\Enums\TeamRole;

class DefaultRolePermissions
{
    public function __construct(private PermissionRegistry $registry) {}

    /**
     * Default permission keys for a system role.
     *
     * @return list<string>
     */
    public function for(TeamRole $role): array
    {
        return match ($role) {
            TeamRole::Owner => $this->registry->keys(),
            TeamRole::Admin => $this->admin(),
            TeamRole::Member => $this->member(),
        };
    }

    /**
     * Admin keeps invitation, team update, email log, and branch management access.
     *
     * @return list<string>
     */
    private function admin(): array
    {
        return [
            'members.view',
            'invitations.view',
            'invitations.create',
            'invitations.delete',
            'team.update',
            'email-logs.view',
            'files.view',
            'files.create',
            'files.delete',
            'branches.view',
            'branches.create',
            'branches.edit',
            'branches.delete',
            'branches.assign',
            'support.view',
            'support.create',
            'notifications.view',
            'api.view',
            'api.edit',
        ];
    }

    /**
     * Member keeps the access a regular workspace member already had.
     *
     * @return list<string>
     */
    private function member(): array
    {
        return [
            'members.view',
            'invitations.view',
            'files.view',
            'files.create',
            'files.delete',
            'branches.view',
            'support.view',
            'support.create',
            'notifications.view',
            'api.view',
            'api.edit',
        ];
    }
}
