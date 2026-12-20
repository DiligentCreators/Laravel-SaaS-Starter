<?php

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('owners can view team settings', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->get(route('team-settings.edit', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant-settings/edit')
            ->where('settings.timezone', 'UTC')
            ->where('settings.locale', 'en'));
});

test('owners can update team timezone and locale', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->patch(route('team-settings.update', $team), [
            'timezone' => 'Asia/Karachi',
            'locale' => 'ur',
        ])
        ->assertRedirect(route('team-settings.edit', $team));

    expect($team->fresh())
        ->timezone->toBe('Asia/Karachi')
        ->locale->toBe('ur');

    $this->assertDatabaseHas('audit_logs', [
        'team_id' => $team->id,
        'user_id' => $owner->id,
        'action' => 'team.settings.updated',
    ]);
});

test('members cannot update team settings', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $member->switchTeam($team);

    $this
        ->actingAs($member)
        ->patch(route('team-settings.update', $team), [
            'timezone' => 'Asia/Karachi',
            'locale' => 'ur',
        ])
        ->assertForbidden();

    expect($team->fresh()->timezone)->toBe('UTC');
});

test('invalid team settings are rejected', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->from(route('team-settings.edit', $team))
        ->patch(route('team-settings.update', $team), [
            'timezone' => 'Not/AZone',
            'locale' => 'fr',
        ])
        ->assertRedirect(route('team-settings.edit', $team))
        ->assertSessionHasErrors(['timezone', 'locale']);
});

test('owners cannot update another team settings', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    $this
        ->actingAs($owner)
        ->patch(route('team-settings.update', $otherTeam), [
            'timezone' => 'Asia/Karachi',
            'locale' => 'ur',
        ])
        ->assertForbidden();
});

test('guests are redirected to login from team settings', function () {
    $team = Team::factory()->create();

    $this
        ->get(route('team-settings.edit', $team))
        ->assertRedirect(route('login'));
});
