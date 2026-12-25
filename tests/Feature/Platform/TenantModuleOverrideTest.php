<?php

use App\Models\Team;
use App\Models\User;
use App\Modules\ModuleManager;
use Inertia\Testing\AssertableInertia as Assert;

test('platform admins can view tenant module overrides', function () {
    $admin = User::factory()->platformAdmin()->create();
    $team = Team::factory()->create();

    $this
        ->actingAs($admin)
        ->get(route('platform.tenants.show', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/tenants/show')
            ->has('modules')
            ->where('modules.0.key', 'billing'));
});

test('platform admins can disable a module for one tenant', function () {
    $admin = User::factory()->platformAdmin()->create();
    $owner = User::factory()->create();
    $team = $owner->currentTeam;

    $payload = collect(app(ModuleManager::class)->tenantOverrideState($team))
        ->mapWithKeys(fn (array $module) => [$module['key'] => $module['locked'] ? false : $module['enabled']])
        ->all();
    $payload['billing'] = false;

    $this
        ->actingAs($admin)
        ->put(route('platform.tenants.modules', $team), [
            'modules' => $payload,
        ])
        ->assertRedirect(route('platform.tenants.show', $team));

    $this
        ->actingAs($owner)
        ->get(route('billing.show', $team))
        ->assertNotFound();
});

test('regular users cannot update tenant module overrides', function () {
    $user = User::factory()->create();
    $team = $user->currentTeam;

    $this
        ->actingAs($user)
        ->put(route('platform.tenants.modules', $team), [
            'modules' => ['billing' => false],
        ])
        ->assertNotFound();
});

test('guests are redirected to login from tenant module overrides', function () {
    $team = Team::factory()->create();

    $this
        ->put(route('platform.tenants.modules', $team), [
            'modules' => ['billing' => false],
        ])
        ->assertRedirect(route('login'));
});

test('a globally disabled module cannot be enabled for one tenant', function () {
    $admin = User::factory()->platformAdmin()->create();
    $team = Team::factory()->create();

    config(['product.modules.support' => false]);

    $payload = collect(app(ModuleManager::class)->tenantOverrideState($team))
        ->mapWithKeys(fn (array $module) => [$module['key'] => $module['locked'] ? false : $module['enabled']])
        ->all();
    $payload['support'] = true;

    $this
        ->actingAs($admin)
        ->from(route('platform.tenants.show', $team))
        ->put(route('platform.tenants.modules', $team), [
            'modules' => $payload,
        ])
        ->assertRedirect(route('platform.tenants.show', $team))
        ->assertSessionHasErrors('modules.support');

    expect(app(ModuleManager::class)->enabledFor($team, 'support'))->toBeFalse();
});

test('tenant module override changes are audited', function () {
    $admin = User::factory()->platformAdmin()->create();
    $team = Team::factory()->create();

    $payload = collect(app(ModuleManager::class)->tenantOverrideState($team))
        ->mapWithKeys(fn (array $module) => [$module['key'] => $module['locked'] ? false : $module['enabled']])
        ->all();
    $payload['billing'] = false;

    $this
        ->actingAs($admin)
        ->put(route('platform.tenants.modules', $team), [
            'modules' => $payload,
        ])
        ->assertRedirect(route('platform.tenants.show', $team));

    $this->assertDatabaseHas('audit_logs', [
        'team_id' => $team->id,
        'user_id' => $admin->id,
        'action' => 'platform.tenant.modules.updated',
    ]);
});

test('tenant users cannot change central module entitlements from the tenant app', function () {
    $user = User::factory()->create();
    $team = $user->currentTeam;

    $payload = collect(app(ModuleManager::class)->workspaceModuleState($team))
        ->mapWithKeys(fn (array $module) => [$module['key'] => $module['key'] === 'billing' ? false : $module['enabled']])
        ->all();

    $this
        ->actingAs($user)
        ->put('/'.$team->slug.'/modules', [
            'modules' => $payload,
        ])
        ->assertRedirect(route('workspace-modules.edit', $team));

    expect(app(ModuleManager::class)->enabledFor($team, 'billing'))->toBeFalse()
        ->and(app(ModuleManager::class)->allowedByCentral($team, 'billing'))->toBeTrue();
});
