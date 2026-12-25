<?php

namespace App\Permissions;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;

class WorkspaceAccess
{
    public function __construct(
        private PermissionRegistry $registry,
        private WorkspaceRoleManager $roles,
    ) {}

    /**
     * Determine whether the user has a workspace permission.
     */
    public function allows(User $user, Team $team, string $permission): bool
    {
        $key = $this->registry->keyForLegacyPermission($permission);

        if (! $this->registry->has($key)) {
            return false;
        }

        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId($team->id);

        try {
            $this->roles->ensureForTeam($team);

            $membership = $user->teamMemberships()
                ->where('team_id', $team->id)
                ->first();

            if ($membership === null || ! $membership->status->allowsAccess()) {
                return false;
            }

            $this->roles->syncMembership($membership);

            $user->unsetRelation('roles')->unsetRelation('permissions');

            if ($membership->role === TeamRole::Owner) {
                return true;
            }

            return $user->checkPermissionTo($key, 'web');
        } finally {
            setPermissionsTeamId($previousTeamId);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }
    }

    /**
     * Permission keys granted to the user in the workspace.
     *
     * @return list<string>
     */
    public function keys(User $user, ?Team $team): array
    {
        if ($team === null) {
            return [];
        }

        $membership = $user->teamMemberships()
            ->where('team_id', $team->id)
            ->first();

        if ($membership === null || ! $membership->status->allowsAccess()) {
            return [];
        }

        if ($membership->role === TeamRole::Owner) {
            $this->roles->ensureForTeam($team);

            return $this->registry->keys();
        }

        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId($team->id);

        try {
            $this->roles->ensureForTeam($team);
            $this->roles->syncMembership($membership);

            $user->unsetRelation('roles')->unsetRelation('permissions');

            $granted = $user->getAllPermissions()->pluck('name')->all();

            return array_values(array_intersect($this->registry->keys(), $granted));
        } finally {
            setPermissionsTeamId($previousTeamId);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }
    }
}
