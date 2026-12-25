<?php

use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia as Assert;

test('a platform admin without a workspace can log in and lands on central overview', function () {
    $admin = User::factory()->platformAdmin()->withoutTeam()->create();

    expect($admin->fresh()->teams()->count())->toBe(0)
        ->and($admin->fresh()->current_team_id)->toBeNull();

    $response = $this->post(route('login.store'), [
        'email' => $admin->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($admin);
    $response->assertRedirect(route('platform.overview'));

    $this
        ->actingAs($admin)
        ->get(route('platform.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/overview')
            ->where('currentTeam', null)
            ->where('teams', []));
});

test('demo seeding does not create a workspace for the platform admin', function () {
    config([
        'demo.enabled' => true,
        'demo.password' => 'password',
    ]);

    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('email', 'demo.platform@example.com')->first();

    expect($admin)->not->toBeNull()
        ->and($admin?->isPlatformAdmin())->toBeTrue()
        ->and($admin?->teams()->count())->toBe(0)
        ->and($admin?->personalTeam())->toBeNull();

    $owner = User::query()->where('email', 'demo.owner@example.com')->first();

    expect($owner?->personalTeam())->not->toBeNull();
});

test('an authenticated platform admin without a workspace is redirected from login to central overview', function () {
    $admin = User::factory()->platformAdmin()->withoutTeam()->create();

    $this
        ->actingAs($admin)
        ->get(route('login'))
        ->assertRedirect(route('platform.overview'));
});

test('a platform admin without a workspace can decline an invitation and return to central overview', function () {
    $admin = User::factory()->platformAdmin()->withoutTeam()->create([
        'email' => 'admin-invite@example.com',
    ]);
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => 'owner']);

    $invitation = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'email' => $admin->email,
        'invited_by' => $owner->id,
    ]);

    $this
        ->actingAs($admin)
        ->delete(route('invitations.decline', $invitation))
        ->assertRedirect(route('platform.overview'));
});

test('a platform admin with workspace membership can still open that workspace', function () {
    $admin = User::factory()->platformAdmin()->create();
    $team = Team::factory()->create();
    $team->members()->attach($admin, ['role' => 'owner']);
    $admin->switchTeam($team);

    $this
        ->actingAs($admin)
        ->get(route('dashboard', $team))
        ->assertOk();
});
