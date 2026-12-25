<?php

use App\Enums\MembershipStatus;
use App\Enums\TeamRole;
use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use App\Modules\ModuleManager;
use App\Permissions\WorkspaceAccess;
use App\Permissions\WorkspaceRoleManager;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;

test('membership roles sync to team scoped spatie roles', function () {
    $owner = User::factory()->create();
    $admin = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);

    setPermissionsTeamId($team->id);

    expect($owner->fresh()->hasRole('Owner'))->toBeTrue()
        ->and($admin->fresh()->hasRole('Admin'))->toBeTrue()
        ->and($member->fresh()->hasRole('Member'))->toBeTrue();
});

test('roles and permissions stay isolated between workspaces', function () {
    $user = User::factory()->create();
    $teamA = Team::factory()->create();
    $teamB = Team::factory()->create();

    $teamA->members()->attach($user, ['role' => TeamRole::Admin->value]);
    $teamB->members()->attach($user, ['role' => TeamRole::Member->value]);

    $access = app(WorkspaceAccess::class);

    expect($access->allows($user, $teamA, 'email-logs.view'))->toBeTrue()
        ->and($access->allows($user, $teamB, 'email-logs.view'))->toBeFalse()
        ->and($access->allows($user, $teamA, 'invitations.create'))->toBeTrue()
        ->and($access->allows($user, $teamB, 'invitations.create'))->toBeFalse();

    $roleA = Role::query()->where('team_id', $teamA->id)->where('name', 'Admin')->first();
    $roleB = Role::query()->where('team_id', $teamB->id)->where('name', 'Admin')->first();

    expect($roleA)->not->toBeNull()
        ->and($roleB)->not->toBeNull()
        ->and($roleA->id)->not->toBe($roleB->id);
});

test('the owner role stays protected and keeps every permission', function () {
    $owner = User::factory()->create();
    $team = $owner->currentTeam;

    $this->actingAs($owner)
        ->get(route('roles.index', $team))
        ->assertOk();

    $ownerRole = Role::query()->where('team_id', $team->id)->where('name', 'Owner')->firstOrFail();

    $this->actingAs($owner)
        ->put(route('roles.permissions.update', [$team, $ownerRole]), [
            'permissions' => ['members.view'],
        ])
        ->assertForbidden();

    $this->actingAs($owner)
        ->delete(route('roles.destroy', [$team, $ownerRole]))
        ->assertForbidden();

    expect(app(WorkspaceAccess::class)->allows($owner, $team, 'roles.manage'))->toBeTrue()
        ->and(app(WorkspaceAccess::class)->allows($owner, $team, 'billing.edit'))->toBeTrue();
});

test('owners can create rename duplicate and delete custom roles', function () {
    $owner = User::factory()->create();
    $team = $owner->currentTeam;

    $this->actingAs($owner)
        ->post(route('roles.store', $team), [
            'name' => 'Manager',
            'description' => 'Can manage day-to-day work.',
        ])
        ->assertRedirect();

    $role = Role::query()->where('team_id', $team->id)->where('name', 'Manager')->firstOrFail();

    $this->actingAs($owner)
        ->patch(route('roles.update', [$team, $role]), [
            'name' => 'Lead',
            'description' => 'Leads the workspace.',
        ])
        ->assertRedirect();

    expect($role->fresh()->name)->toBe('Lead');

    $this->actingAs($owner)
        ->post(route('roles.duplicate', [$team, $role->fresh()]))
        ->assertRedirect();

    expect(Role::query()->where('team_id', $team->id)->where('name', 'Lead copy')->exists())->toBeTrue();

    $this->actingAs($owner)
        ->delete(route('roles.destroy', [$team, $role->fresh()]))
        ->assertRedirect(route('roles.index', $team));

    expect(Role::query()->where('team_id', $team->id)->where('name', 'Lead')->exists())->toBeFalse();
});

test('custom role deletion is blocked when members are assigned', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $owner->switchTeam($team);

    app(WorkspaceRoleManager::class)->ensureForTeam($team);

    $role = Role::query()->create([
        'team_id' => $team->id,
        'name' => 'Support',
        'guard_name' => 'web',
        'is_protected' => false,
    ]);

    setPermissionsTeamId($team->id);
    $member->assignRole($role);

    $this->actingAs($owner)
        ->delete(route('roles.destroy', [$team, $role]))
        ->assertStatus(422);

    expect(Role::query()->whereKey($role->id)->exists())->toBeTrue();
});

test('role creation rejects a missing name', function () {
    $owner = User::factory()->create();
    $team = $owner->currentTeam;

    $this->actingAs($owner)
        ->from(route('roles.index', $team))
        ->post(route('roles.store', $team), [
            'name' => '',
        ])
        ->assertRedirect(route('roles.index', $team))
        ->assertSessionHasErrors([
            'name' => 'The name field is required.',
        ]);
});

test('role creation rejects reserved system role names', function (string $name) {
    $owner = User::factory()->create();
    $team = $owner->currentTeam;

    $this->actingAs($owner)
        ->from(route('roles.index', $team))
        ->post(route('roles.store', $team), [
            'name' => $name,
        ])
        ->assertRedirect(route('roles.index', $team))
        ->assertSessionHasErrors([
            'name' => 'A role with this name already exists in this workspace.',
        ]);

    expect(Role::query()->where('team_id', $team->id)->where('name', $name)->count())->toBe(1);
})->with(['Owner', 'Admin', 'Member']);

test('permission matrix updates reject unknown permissions', function () {
    $owner = User::factory()->create();
    $team = $owner->currentTeam;
    $adminRole = Role::query()->where('team_id', $team->id)->where('name', 'Admin')->firstOrFail();

    $this->actingAs($owner)
        ->from(route('roles.index', $team))
        ->put(route('roles.permissions.update', [$team, $adminRole]), [
            'permissions' => ['not.a.real.permission'],
        ])
        ->assertRedirect(route('roles.index', $team))
        ->assertSessionHasErrors([
            'permissions.0' => 'One or more permissions are not recognised.',
        ]);
});

test('non owners with roles manage cannot grant permissions they do not hold', function () {
    $owner = User::factory()->create();
    $admin = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);
    $admin->switchTeam($team);

    app(WorkspaceRoleManager::class)->ensureForTeam($team);

    $adminRole = Role::query()->with('permissions')->where('team_id', $team->id)->where('name', 'Admin')->firstOrFail();
    $memberRole = Role::query()->where('team_id', $team->id)->where('name', 'Member')->firstOrFail();

    $this->actingAs($owner)
        ->put(route('roles.permissions.update', [$team, $adminRole]), [
            'permissions' => [...$adminRole->permissions->pluck('name')->all(), 'roles.manage'],
        ])
        ->assertRedirect();

    $this->actingAs($admin)
        ->put(route('roles.permissions.update', [$team, $memberRole]), [
            'permissions' => ['members.view', 'billing.edit'],
        ])
        ->assertForbidden();

    $this->actingAs($owner)
        ->put(route('roles.permissions.update', [$team, $memberRole]), [
            'permissions' => ['members.view', 'billing.edit'],
        ])
        ->assertRedirect();
});

test('non owners with roles manage cannot duplicate a role with permissions they lack', function () {
    $owner = User::factory()->create();
    $admin = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);
    $admin->switchTeam($team);

    app(WorkspaceRoleManager::class)->ensureForTeam($team);

    $adminRole = Role::query()->with('permissions')->where('team_id', $team->id)->where('name', 'Admin')->firstOrFail();

    $this->actingAs($owner)
        ->put(route('roles.permissions.update', [$team, $adminRole]), [
            'permissions' => [...$adminRole->permissions->pluck('name')->all(), 'roles.manage'],
        ])
        ->assertRedirect();

    $privileged = Role::query()->create([
        'team_id' => $team->id,
        'name' => 'Billing',
        'guard_name' => 'web',
        'is_protected' => false,
    ]);
    $allowed = Role::query()->create([
        'team_id' => $team->id,
        'name' => 'Viewer',
        'guard_name' => 'web',
        'is_protected' => false,
    ]);

    setPermissionsTeamId($team->id);
    $privileged->syncPermissions(['members.view', 'billing.edit']);
    $allowed->syncPermissions(['members.view']);

    $this->actingAs($admin)
        ->post(route('roles.duplicate', [$team, $privileged]))
        ->assertForbidden();

    expect(Role::query()->where('team_id', $team->id)->where('name', 'Billing copy')->exists())->toBeFalse();

    $this->actingAs($admin)
        ->post(route('roles.duplicate', [$team, $allowed]))
        ->assertRedirect();

    $copy = Role::query()->where('team_id', $team->id)->where('name', 'Viewer copy')->firstOrFail();

    setPermissionsTeamId($team->id);

    expect($copy->permissions->pluck('name')->all())->toBe(['members.view']);

    $this->actingAs($owner)
        ->post(route('roles.duplicate', [$team, $privileged]))
        ->assertRedirect();

    expect(Role::query()->where('team_id', $team->id)->where('name', 'Billing copy')->exists())->toBeTrue();
});

test('members cannot manage workspace roles', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $member->switchTeam($team);

    $this->actingAs($member)
        ->get(route('roles.index', $team))
        ->assertForbidden();

    $this->actingAs($member)
        ->post(route('roles.store', $team), ['name' => 'Hacker'])
        ->assertForbidden();
});

test('existing route authorization keeps owner admin and member parity', function () {
    $owner = User::factory()->create();
    $admin = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);

    $this->actingAs($owner)->get(route('billing.show', $team))->assertOk();
    $this->actingAs($admin)->get(route('billing.show', $team))->assertForbidden();

    $this->actingAs($admin)->get(route('email-logs.index', $team))->assertOk();
    $this->actingAs($owner)->get(route('audit.index', $team))->assertOk();
    $this->actingAs($admin)->get(route('audit.index', $team))->assertForbidden();

    $this->actingAs($admin)
        ->post(route('teams.invitations.store', $team), [
            'email' => 'parity@example.com',
            'role' => TeamRole::Member->value,
        ])
        ->assertRedirect();

    $team->members()->attach($member, ['role' => TeamRole::Member->value]);

    $this->actingAs($member)->get(route('billing.show', $team))->assertForbidden();
    $this->actingAs($member)->get(route('email-logs.index', $team))->assertForbidden();

    $this->actingAs($member)
        ->post(route('teams.invitations.store', $team), [
            'email' => 'blocked@example.com',
            'role' => TeamRole::Member->value,
        ])
        ->assertForbidden();

    expect(Gate::forUser($admin)->allows('update', $team))->toBeTrue()
        ->and(Gate::forUser($member)->allows('update', $team))->toBeFalse();
});

test('suspended members receive no workspace permissions', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, [
        'role' => TeamRole::Admin->value,
        'status' => MembershipStatus::Suspended->value,
    ]);

    expect(app(WorkspaceAccess::class)->allows($member, $team, 'email-logs.view'))->toBeFalse()
        ->and(app(WorkspaceAccess::class)->keys($member, $team))->toBe([]);

    $this->actingAs($member)
        ->get(route('email-logs.index', $team))
        ->assertForbidden();
});

test('queued jobs restore the permission team id and reset afterwards', function () {
    $owner = User::factory()->create();
    $team = $owner->currentTeam;

    app(TenantContext::class)->set($team);
    setPermissionsTeamId($team->id);

    dispatch(function (): void {
        cache()->put('permission_job_team_id', getPermissionsTeamId());
    });

    expect(cache()->get('permission_job_team_id'))->toBe($team->id)
        ->and(getPermissionsTeamId())->toBe($team->id);
});

test('workspace module toggles stay isolated between workspaces', function () {
    $ownerA = User::factory()->create();
    $ownerB = User::factory()->create();
    $teamA = $ownerA->currentTeam;
    $teamB = $ownerB->currentTeam;

    $this->actingAs($ownerA)
        ->put(route('workspace-modules.update', $teamA), [
            'modules' => collect(app(ModuleManager::class)->workspaceModuleState($teamA))
                ->mapWithKeys(fn (array $module) => [$module['key'] => $module['key'] === 'billing' ? false : $module['enabled']])
                ->all(),
        ])
        ->assertRedirect(route('workspace-modules.edit', $teamA));

    $this->actingAs($ownerA)
        ->get(route('billing.show', $teamA))
        ->assertNotFound();

    $this->actingAs($ownerB)
        ->get(route('billing.show', $teamB))
        ->assertOk();
});

test('workspace owners cannot enable a module disabled by central', function () {
    $owner = User::factory()->create();
    $team = $owner->currentTeam;

    app(ModuleManager::class)->syncTenantOverrides($team, [
        'billing' => false,
    ]);

    $payload = collect(app(ModuleManager::class)->workspaceModuleState($team))
        ->mapWithKeys(fn (array $module) => [$module['key'] => true])
        ->all();

    $this->actingAs($owner)
        ->from(route('workspace-modules.edit', $team))
        ->put(route('workspace-modules.update', $team), [
            'modules' => $payload,
        ])
        ->assertRedirect(route('workspace-modules.edit', $team))
        ->assertSessionHasErrors('modules.billing');

    expect(app(ModuleManager::class)->enabledFor($team, 'billing'))->toBeFalse();
});

test('inertia shares the current workspace permission keys', function () {
    $owner = User::factory()->create();
    $team = $owner->currentTeam;

    $this->actingAs($owner)
        ->get(route('dashboard', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('auth.permissions')
            ->where('auth.permissions', fn ($permissions) => collect($permissions)->contains('roles.manage')));
});

test('members can open the dashboard with their workspace permission keys', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $member->switchTeam($team);

    $this->actingAs($member)
        ->get(route('dashboard', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('auth.permissions')
            ->where('auth.permissions', fn ($permissions) => collect($permissions)->contains('members.view')
                && collect($permissions)->doesntContain('roles.manage')
                && collect($permissions)->doesntContain('roles.view')));
});

test('disabled module permission groups stay stored but hidden from the matrix', function () {
    $owner = User::factory()->create();
    $team = $owner->currentTeam;

    app(ModuleManager::class)->syncWorkspaceModules($team, [
        'billing' => false,
    ]);

    $this->actingAs($owner)
        ->get(route('roles.index', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('roles/index')
            ->where('groups', fn ($groups) => collect($groups)->pluck('key')->doesntContain('billing')));

    $adminRole = Role::query()->where('team_id', $team->id)->where('name', 'Admin')->firstOrFail();

    setPermissionsTeamId($team->id);
    $adminRole->syncPermissions([
        ...$adminRole->permissions->pluck('name')->all(),
        'billing.view',
    ]);

    $this->actingAs($owner)
        ->put(route('roles.permissions.update', [$team, $adminRole]), [
            'permissions' => ['members.view'],
        ])
        ->assertRedirect();

    setPermissionsTeamId($team->id);

    expect($adminRole->fresh()->permissions->pluck('name')->all())
        ->toContain('members.view')
        ->toContain('billing.view');
});

test('a workspace cannot update another workspace role', function () {
    $owner = User::factory()->create();
    $otherOwner = User::factory()->create();
    $team = $owner->currentTeam;
    $otherTeam = $otherOwner->currentTeam;
    $foreignRole = Role::query()->where('team_id', $otherTeam->id)->where('name', 'Admin')->firstOrFail();

    $this->actingAs($owner)
        ->put(route('roles.permissions.update', [$team, $foreignRole]), [
            'permissions' => ['members.view'],
        ])
        ->assertNotFound();
});

test('members cannot update workspace modules', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $member->switchTeam($team);

    $this->actingAs($member)
        ->put(route('workspace-modules.update', $team), [
            'modules' => ['billing' => false],
        ])
        ->assertForbidden();

    expect(app(ModuleManager::class)->enabledFor($team, 'billing'))->toBeTrue();
});
