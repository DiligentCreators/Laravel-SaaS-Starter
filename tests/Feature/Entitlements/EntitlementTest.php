<?php

use App\Entitlements\EntitlementManager;
use App\Enums\TeamRole;
use App\Models\Plan;
use App\Models\Team;
use App\Models\User;

test('entitlements read seat limits from the local plan', function () {
    $team = Team::factory()->create();

    expect(app(EntitlementManager::class)->limit($team, 'seats'))->toBe(3);
});

test('invitations are rejected when the team seat limit is reached', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    $member = User::factory()->create();
    $anotherMember = User::factory()->create();
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $team->members()->attach($anotherMember, ['role' => TeamRole::Member->value]);

    $this
        ->actingAs($owner)
        ->post(route('teams.invitations.store', $team), [
            'email' => 'extra@example.com',
            'role' => TeamRole::Member->value,
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('team_invitations', [
        'team_id' => $team->id,
        'email' => 'extra@example.com',
    ]);
});

test('branch creation is rejected when the team branch limit is reached', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this->actingAs($owner)->post(route('branches.store', $team), ['name' => 'One'])->assertRedirect();
    $this->actingAs($owner)->post(route('branches.store', $team), ['name' => 'Two'])->assertRedirect();

    $this
        ->actingAs($owner)
        ->post(route('branches.store', $team), ['name' => 'Three'])
        ->assertForbidden();

    $this->assertDatabaseMissing('branches', [
        'team_id' => $team->id,
        'name' => 'Three',
    ]);
});

test('changing the local plan changes entitlements without calling stripe', function () {
    $team = Team::factory()->create();
    $pro = Plan::query()->where('slug', 'pro')->firstOrFail();

    $team->forceFill(['plan_id' => $pro->id])->save();

    expect(app(EntitlementManager::class)->limit($team->fresh(), 'seats'))->toBe(25);
});
