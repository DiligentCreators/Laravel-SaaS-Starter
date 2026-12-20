<?php

use App\Enums\MembershipStatus;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;

test('owners can suspend a team member', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);

    $this
        ->actingAs($owner)
        ->post(route('teams.members.suspend', [$team, $member]))
        ->assertRedirect(route('teams.edit', $team));

    $this->assertDatabaseHas('team_members', [
        'team_id' => $team->id,
        'user_id' => $member->id,
        'status' => MembershipStatus::Suspended->value,
    ]);
});

test('members cannot suspend another member', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $otherMember = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $team->members()->attach($otherMember, ['role' => TeamRole::Member->value]);

    $this
        ->actingAs($member)
        ->post(route('teams.members.suspend', [$team, $otherMember]))
        ->assertForbidden();

    $this->assertDatabaseHas('team_members', [
        'team_id' => $team->id,
        'user_id' => $otherMember->id,
        'status' => MembershipStatus::Active->value,
    ]);
});

test('the team owner cannot be suspended', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    $this
        ->actingAs($owner)
        ->post(route('teams.members.suspend', [$team, $owner]))
        ->assertForbidden();
});

test('suspended members cannot open the team dashboard', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, [
        'role' => TeamRole::Member->value,
        'status' => MembershipStatus::Suspended->value,
    ]);
    $member->switchTeam($team);

    $this
        ->actingAs($member)
        ->get(route('dashboard', $team))
        ->assertForbidden();
});

test('owners can reactivate a suspended member', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, [
        'role' => TeamRole::Member->value,
        'status' => MembershipStatus::Suspended->value,
    ]);

    $this
        ->actingAs($owner)
        ->post(route('teams.members.reactivate', [$team, $member]))
        ->assertRedirect(route('teams.edit', $team));

    $this->assertDatabaseHas('team_members', [
        'team_id' => $team->id,
        'user_id' => $member->id,
        'status' => MembershipStatus::Active->value,
    ]);
});

test('guests cannot suspend a team member', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);

    $this
        ->post(route('teams.members.suspend', [$team, $member]))
        ->assertRedirect(route('login'));
});
