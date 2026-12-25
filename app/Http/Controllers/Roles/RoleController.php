<?php

namespace App\Http\Controllers\Roles;

use App\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Roles\StoreRoleRequest;
use App\Http\Requests\Roles\UpdateRolePermissionsRequest;
use App\Http\Requests\Roles\UpdateRoleRequest;
use App\Models\Role;
use App\Models\Scopes\TenantScope;
use App\Models\Team;
use App\Models\User;
use App\Permissions\PermissionRegistry;
use App\Permissions\WorkspaceAccess;
use App\Permissions\WorkspaceRoleManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function __construct(
        private PermissionRegistry $registry,
        private WorkspaceRoleManager $roles,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * Display workspace roles and the permission matrix.
     */
    public function index(Request $request, Team $current_team): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);
        abort_unless(
            $user->hasWorkspacePermission($current_team, 'roles.view')
            || $user->hasWorkspacePermission($current_team, 'roles.manage'),
            403,
        );

        $this->roles->ensureForTeam($current_team);

        $selectedId = $request->integer('role');

        $roles = Role::query()
            ->with('permissions')
            ->where('team_id', $current_team->id)
            ->where('guard_name', 'web')
            ->orderByRaw("CASE name WHEN 'Owner' THEN 0 WHEN 'Admin' THEN 1 WHEN 'Member' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role) => $this->serializeRole($current_team, $role));

        $selected = $roles->firstWhere('id', $selectedId) ?? $roles->first();

        return Inertia::render('roles/index', [
            'roles' => $roles->values(),
            'selectedRoleId' => $selected['id'] ?? null,
            'groups' => $this->registry->groupsFor($current_team),
            'canManageRoles' => $user->hasWorkspacePermission($current_team, 'roles.manage'),
        ]);
    }

    /**
     * Create a custom workspace role.
     */
    public function store(StoreRoleRequest $request, Team $current_team): RedirectResponse
    {
        $this->roles->ensureForTeam($current_team);

        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId($current_team->id);

        try {
            $role = Role::query()->create([
                'team_id' => $current_team->id,
                'name' => $request->validated('name'),
                'guard_name' => 'web',
                'description' => $request->validated('description'),
                'is_protected' => false,
            ]);
        } finally {
            setPermissionsTeamId($previousTeamId);
        }

        $this->auditLogger->record($request->user(), $current_team, 'role.created', $role, [
            'after' => ['name' => $role->name, 'description' => $role->description, 'permissions' => []],
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role created.')]);

        return to_route('roles.index', ['current_team' => $current_team, 'role' => $role->id]);
    }

    /**
     * Rename a custom workspace role.
     */
    public function update(UpdateRoleRequest $request, Team $current_team, int $role): RedirectResponse
    {
        $workspaceRole = $this->roleOrFail($current_team, $role);

        abort_if($workspaceRole->isProtected(), 403, __('Protected roles cannot be renamed.'));

        $before = [
            'name' => $workspaceRole->name,
            'description' => $workspaceRole->description,
        ];

        $workspaceRole->update([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
        ]);

        $this->auditLogger->record($request->user(), $current_team, 'role.updated', $workspaceRole, [
            'before' => $before,
            'after' => [
                'name' => $workspaceRole->name,
                'description' => $workspaceRole->description,
            ],
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role updated.')]);

        return to_route('roles.index', ['current_team' => $current_team, 'role' => $workspaceRole->id]);
    }

    /**
     * Duplicate a workspace role and its permissions.
     */
    public function duplicate(Request $request, Team $current_team, int $role): RedirectResponse
    {
        abort_unless($request->user()?->hasWorkspacePermission($current_team, 'roles.manage'), 403);

        $workspaceRole = $this->roleOrFail($current_team, $role);
        $copyName = $this->uniqueCopyName($current_team, $workspaceRole->name);

        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId($current_team->id);

        try {
            /** @var list<string> $sourcePermissions */
            $sourcePermissions = array_values($workspaceRole->permissions()->pluck('name')->all());
            $this->ensureActorMayGrant($request->user(), $current_team, $sourcePermissions);

            $copy = Role::query()->create([
                'team_id' => $current_team->id,
                'name' => $copyName,
                'guard_name' => 'web',
                'description' => $workspaceRole->description,
                'is_protected' => false,
            ]);

            $copy->syncPermissions($sourcePermissions);
        } finally {
            setPermissionsTeamId($previousTeamId);
        }

        $this->auditLogger->record($request->user(), $current_team, 'role.duplicated', $copy, [
            'source' => $workspaceRole->name,
            'after' => [
                'name' => $copy->name,
                'permissions' => $copy->permissions->pluck('name')->values()->all(),
            ],
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role duplicated.')]);

        return to_route('roles.index', ['current_team' => $current_team, 'role' => $copy->id]);
    }

    /**
     * Delete a custom workspace role.
     */
    public function destroy(Request $request, Team $current_team, int $role): RedirectResponse
    {
        abort_unless($request->user()?->hasWorkspacePermission($current_team, 'roles.manage'), 403);

        $workspaceRole = $this->roleOrFail($current_team, $role);

        abort_if($workspaceRole->isProtected(), 403, __('Protected roles cannot be deleted.'));

        $assigned = $this->roles->assignedMemberCount($current_team, $workspaceRole);

        abort_if($assigned > 0, 422, __('This role is assigned to :count members.', ['count' => $assigned]));

        $before = [
            'name' => $workspaceRole->name,
            'permissions' => $workspaceRole->permissions->pluck('name')->values()->all(),
        ];

        $workspaceRole->delete();

        $this->auditLogger->record($request->user(), $current_team, 'role.deleted', null, [
            'before' => $before,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role deleted.')]);

        return to_route('roles.index', $current_team);
    }

    /**
     * Replace a role's permissions with a registry-validated set.
     */
    public function updatePermissions(UpdateRolePermissionsRequest $request, Team $current_team, int $role): RedirectResponse
    {
        $workspaceRole = $this->roleOrFail($current_team, $role);

        abort_if($workspaceRole->isOwner(), 403, __('The Owner role always has full access.'));

        /** @var list<string> $submitted */
        $submitted = array_values(array_unique($request->validated('permissions')));
        $this->ensureActorMayGrant($request->user(), $current_team, $submitted);
        $permissions = $this->permissionsWithHiddenModules($current_team, $workspaceRole, $submitted);

        $before = $workspaceRole->permissions->pluck('name')->values()->all();

        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId($current_team->id);

        try {
            $workspaceRole->syncPermissions($permissions);
        } finally {
            setPermissionsTeamId($previousTeamId);
        }

        $this->auditLogger->record($request->user(), $current_team, 'role.permissions.updated', $workspaceRole, [
            'before' => ['permissions' => $before],
            'after' => ['permissions' => $permissions],
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Permissions saved for :role', ['role' => $workspaceRole->name])]);

        return to_route('roles.index', ['current_team' => $current_team, 'role' => $workspaceRole->id]);
    }

    /**
     * Non-owners may only grant permissions they already hold.
     *
     * @param  list<string>  $submitted
     */
    private function ensureActorMayGrant(?User $user, Team $team, array $submitted): void
    {
        abort_unless($user instanceof User, 403);

        if ($user->ownsTeam($team)) {
            return;
        }

        $held = app(WorkspaceAccess::class)->keys($user, $team);

        abort_unless(array_diff($submitted, $held) === [], 403);
    }

    /**
     * Resolve a workspace-scoped role or fail closed.
     */
    private function roleOrFail(Team $team, int $roleId): Role
    {
        $role = $this->roles->roleForTeam($team, $roleId);

        abort_unless($role instanceof Role, 404);

        return $role;
    }

    /**
     * Serialize a role for the matrix page.
     *
     * @return array{id: int, name: string, description: string|null, protected: bool, owner: bool, memberCount: int, permissions: list<string>}
     */
    private function serializeRole(Team $team, Role $role): array
    {
        $permissions = $this->registry->keys();

        if (! $role->isOwner()) {
            $permissions = [];

            foreach ($role->permissions as $permission) {
                $permissions[] = $permission->name;
            }
        }

        return [
            'id' => $role->id,
            'name' => $role->name,
            'description' => $role->description,
            'protected' => $role->isProtected(),
            'owner' => $role->isOwner(),
            'memberCount' => $this->memberCount($team, $role),
            'permissions' => $permissions,
        ];
    }

    /**
     * Count members who currently hold the role in this workspace.
     */
    private function memberCount(Team $team, Role $role): int
    {
        if ($role->isProtected()) {
            $membershipRole = strtolower($role->name);

            return $team->memberships()
                ->withoutGlobalScope(TenantScope::class)
                ->where('role', $membershipRole)
                ->count();
        }

        return $this->roles->assignedMemberCount($team, $role);
    }

    /**
     * Keep stored permissions for modules hidden from the current matrix.
     *
     * @param  list<string>  $submitted
     * @return list<string>
     */
    private function permissionsWithHiddenModules(Team $team, Role $role, array $submitted): array
    {
        $visible = collect($this->registry->groupsFor($team))
            ->flatMap(fn (array $group) => collect($group['resources'])->flatMap(
                fn (array $resource) => collect($resource['permissions'])->pluck('key'),
            ))
            ->all();

        $hidden = $role->permissions
            ->pluck('name')
            ->reject(fn (string $key) => in_array($key, $visible, true))
            ->values()
            ->all();

        return array_values(array_unique([...$submitted, ...$hidden]));
    }

    /**
     * Build a unique copy name inside the workspace.
     */
    private function uniqueCopyName(Team $team, string $name): string
    {
        $base = $name.' copy';
        $candidate = $base;
        $suffix = 2;

        while (Role::query()->where('team_id', $team->id)->where('name', $candidate)->exists()) {
            $candidate = $base.' '.$suffix;
            $suffix++;
        }

        return $candidate;
    }
}
