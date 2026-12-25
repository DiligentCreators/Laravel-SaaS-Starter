<?php

use App\Enums\TeamRole;
use App\Models\Role;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('members without members or invitation view cannot open team and staff', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $member->switchTeam($team);

    $memberRole = Role::query()->where('team_id', $team->id)->where('name', 'Member')->firstOrFail();

    $this->actingAs($owner)
        ->put(route('roles.permissions.update', [$team, $memberRole]), [
            'permissions' => ['files.view'],
        ])
        ->assertRedirect();

    $this->actingAs($member)
        ->get(route('team.show', $team))
        ->assertForbidden();
});

test('invitation codes are hidden without invitation view permission', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $member->switchTeam($team);

    $invitation = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'invited_by' => $owner->id,
    ]);

    $memberRole = Role::query()->where('team_id', $team->id)->where('name', 'Member')->firstOrFail();

    $this->actingAs($owner)
        ->put(route('roles.permissions.update', [$team, $memberRole]), [
            'permissions' => ['members.view', 'files.view'],
        ])
        ->assertRedirect();

    $this->actingAs($member)
        ->get(route('team.show', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('members')
            ->has('invitations', 0)
            ->where('invitations', fn ($invitations) => collect($invitations)->doesntContain('code', $invitation->code)));
});
