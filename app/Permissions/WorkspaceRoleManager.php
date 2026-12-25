<?php

namespace App\Permissions;

use App\Enums\TeamRole;
use App\Models\Membership;
use App\Models\Role;
use App\Models\Scopes\TenantScope;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class WorkspaceRoleManager
{
    /**
     * @var array<int, true>
     */
    private array $ensuredTeams = [];

    private bool $permissionsEnsured = false;

    public function __construct(
        private PermissionRegistry $registry,
        private DefaultRolePermissions $defaults,
        private PermissionRegistrar $registrar,
    ) {}

    /**
     * Create missing registry permissions.
     */
    public function ensurePermissions(): void
    {
        if ($this->permissionsEnsured || ! $this->tablesReady()) {
            return;
        }

        foreach ($this->registry->keys() as $key) {
            Permission::findOrCreate($key, 'web');
        }

        $this->permissionsEnsured = true;
        $this->registrar->forgetCachedPermissions();
    }

    /**
     * Seed protected Owner, Admin, and Member roles for a workspace.
     */
    public function ensureForTeam(Team $team): void
    {
        if (! $this->tablesReady()) {
            return;
        }

        $this->ensurePermissions();

        if (isset($this->ensuredTeams[$team->id])) {
            $this->syncOwnerPermissions($team);

            return;
        }

        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId($team->id);

        try {
            foreach (TeamRole::cases() as $role) {
                $workspaceRole = Role::query()->firstOrCreate(
                    [
                        'team_id' => $team->id,
                        'name' => $role->label(),
                        'guard_name' => 'web',
                    ],
                    [
                        'description' => $this->systemDescription($role),
                        'is_protected' => true,
                    ],
                );

                if (! $workspaceRole->is_protected) {
                    $workspaceRole->forceFill([
                        'is_protected' => true,
                        'description' => $workspaceRole->description ?: $this->systemDescription($role),
                    ])->save();
                }

                if ($workspaceRole->wasRecentlyCreated || $role === TeamRole::Owner) {
                    $workspaceRole->syncPermissions($this->defaults->for($role));
                }
            }

            $this->ensuredTeams[$team->id] = true;
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }

    /**
     * Keep Spatie roles aligned with the membership role without dropping custom roles.
     */
    public function syncMembership(Membership $membership): void
    {
        if (! $this->tablesReady()) {
            return;
        }

        $team = $membership->team ?? Team::query()->find($membership->team_id);
        $user = $membership->user ?? User::query()->find($membership->user_id);

        if (! $team instanceof Team || ! $user instanceof User) {
            return;
        }

        $this->ensureForTeam($team);

        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId($team->id);

        try {
            $user->unsetRelation('roles')->unsetRelation('permissions');

            $systemName = $membership->role->label();
            $customRoles = [];

            foreach ($user->roles as $assignedRole) {
                if (! $assignedRole instanceof Role) {
                    continue;
                }

                if ((int) $assignedRole->team_id === $team->id && ! $assignedRole->isProtected()) {
                    $customRoles[] = $assignedRole->name;
                }
            }

            if ($membership->role === TeamRole::Owner) {
                $user->syncRoles([$systemName]);
            } else {
                $user->syncRoles([$systemName, ...$customRoles]);
            }

            $user->unsetRelation('roles')->unsetRelation('permissions');
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }

    /**
     * Remove team-scoped role assignments when a membership ends.
     */
    public function forgetMembership(Membership $membership): void
    {
        if (! $this->tablesReady()) {
            return;
        }

        $user = $membership->user ?? User::query()->find($membership->user_id);

        if (! $user instanceof User) {
            return;
        }

        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId($membership->team_id);

        try {
            $user->unsetRelation('roles')->unsetRelation('permissions');
            $user->syncRoles([]);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }

    /**
     * Find a role that belongs to the given workspace.
     */
    public function roleForTeam(Team $team, int $roleId): ?Role
    {
        return Role::query()
            ->where('team_id', $team->id)
            ->whereKey($roleId)
            ->first();
    }

    /**
     * Count members assigned to a workspace role.
     */
    public function assignedMemberCount(Team $team, Role $role): int
    {
        return Membership::query()
            ->withoutGlobalScope(TenantScope::class)
            ->where('team_id', $team->id)
            ->whereHas('user.roles', function ($query) use ($team, $role): void {
                $query->where('roles.id', $role->id)
                    ->where('roles.team_id', $team->id);
            })
            ->count();
    }

    /**
     * Keep the protected Owner role on every registered permission.
     */
    public function syncOwnerPermissions(Team $team): void
    {
        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId($team->id);

        try {
            $owner = Role::query()
                ->where('team_id', $team->id)
                ->where('name', 'Owner')
                ->where('guard_name', 'web')
                ->first();

            $owner?->syncPermissions($this->registry->keys());
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }

    /**
     * Reset the in-memory ensure cache, used after tests mutate teams.
     */
    public function flushRuntimeCache(): void
    {
        $this->ensuredTeams = [];
        $this->permissionsEnsured = false;
    }

    /**
     * Determine whether the permission tables are available.
     */
    private function tablesReady(): bool
    {
        try {
            return Schema::hasTable('roles') && Schema::hasTable('permissions');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Default description for a system role.
     */
    private function systemDescription(TeamRole $role): string
    {
        return match ($role) {
            TeamRole::Owner => 'Full access to this workspace.',
            TeamRole::Admin => 'Can manage day-to-day workspace work.',
            TeamRole::Member => 'Standard workspace member access.',
        };
    }
}
