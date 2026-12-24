<?php

use App\Enums\TeamRole;
use App\Enums\TenantStatus;
use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('platform admins can view the tenant directory', function () {
    $admin = User::factory()->platformAdmin()->create();
    $team = Team::factory()->create(['name' => 'Northwind']);

    $this
        ->actingAs($admin)
        ->get(route('platform.tenants.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/tenants/index')
            ->has('tenants'));
});

test('regular users cannot view the tenant directory', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('platform.tenants.index'))
        ->assertForbidden();
});

test('guests are redirected to login from the tenant directory', function () {
    $this
        ->get(route('platform.tenants.index'))
        ->assertRedirect(route('login'));
});

test('platform admins cannot open tenant routes without membership', function () {
    $admin = User::factory()->platformAdmin()->create();
    $team = Team::factory()->create();

    $this
        ->actingAs($admin)
        ->get(route('dashboard', $team))
        ->assertForbidden();
});

test('platform admins can suspend a tenant', function () {
    $admin = User::factory()->platformAdmin()->create();
    $team = Team::factory()->create();

    $this
        ->actingAs($admin)
        ->patch(route('platform.tenants.status', $team), [
            'status' => TenantStatus::Suspended->value,
        ])
        ->assertRedirect(route('platform.tenants.show', $team));

    expect($team->fresh()->status)->toBe(TenantStatus::Suspended);

    $this->assertDatabaseHas('audit_logs', [
        'team_id' => $team->id,
        'user_id' => $admin->id,
        'action' => 'platform.tenant.status.updated',
    ]);
});

test('invalid tenant status transitions are rejected', function () {
    $admin = User::factory()->platformAdmin()->create();
    $team = Team::factory()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.tenants.show', $team))
        ->patch(route('platform.tenants.status', $team), [
            'status' => TenantStatus::Archived->value,
        ])
        ->assertStatus(422);

    expect($team->fresh()->status)->toBe(TenantStatus::Active);
});

test('platform admins can impersonate a tenant member', function () {
    $admin = User::factory()->platformAdmin()->create();
    $owner = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    $this
        ->actingAs($admin)
        ->post(route('platform.impersonation.store', [$team, $owner]))
        ->assertRedirect(route('dashboard', $team));

    $this->assertAuthenticatedAs($owner);

    $this->assertDatabaseHas('audit_logs', [
        'team_id' => $team->id,
        'user_id' => $admin->id,
        'action' => 'platform.impersonation.started',
    ]);

    $this
        ->get(route('dashboard', $team))
        ->assertOk();
});

test('impersonation can be stopped', function () {
    $admin = User::factory()->platformAdmin()->create();
    $owner = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    $this->actingAs($admin)
        ->post(route('platform.impersonation.store', [$team, $owner]));

    $this
        ->delete(route('impersonation.destroy'))
        ->assertRedirect(route('platform.overview'));

    $this->assertAuthenticatedAs($admin);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'platform.impersonation.stopped',
        'user_id' => $admin->id,
    ]);
});

test('platform administrators cannot be impersonated', function () {
    $admin = User::factory()->platformAdmin()->create();
    $otherAdmin = User::factory()->platformAdmin()->create();
    $team = Team::factory()->create();

    $team->members()->attach($otherAdmin, ['role' => TeamRole::Owner->value]);

    $this
        ->actingAs($admin)
        ->post(route('platform.impersonation.store', [$team, $otherAdmin]))
        ->assertForbidden();

    $this->assertAuthenticatedAs($admin);
});

test('nested impersonation is rejected', function () {
    $admin = User::factory()->platformAdmin()->create();
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);

    $this
        ->actingAs($admin)
        ->post(route('platform.impersonation.store', [$team, $owner]));

    $this
        ->post(route('platform.impersonation.store', [$team, $member]))
        ->assertForbidden();

    $this->assertAuthenticatedAs($owner);
});

test('users cannot impersonate members of another team through a tenant they do not belong to', function () {
    $admin = User::factory()->platformAdmin()->create();
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();

    $otherTeam->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    $this
        ->actingAs($admin)
        ->post(route('platform.impersonation.store', [$team, $owner]))
        ->assertNotFound();
});

test('the grant platform admin command grants access', function () {
    $user = User::factory()->create();

    $this->artisan('platform-admin:grant', ['email' => $user->email])
        ->assertSuccessful();

    expect($user->fresh()->isPlatformAdmin())->toBeTrue();
});
