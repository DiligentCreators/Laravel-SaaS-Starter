<?php

use App\Enums\TeamRole;
use App\Models\Membership;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Tenancy\TenantContext;

test('members cannot open another team dashboard', function () {
    $user = User::factory()->create();
    $otherTeam = Team::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('dashboard', $otherTeam))
        ->assertForbidden();
});

test('cancelling another team invitation through the current team returns 404', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();
    $otherOwner = User::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $otherTeam->members()->attach($otherOwner, ['role' => TeamRole::Owner->value]);

    $invitation = TeamInvitation::factory()->create([
        'team_id' => $otherTeam->id,
        'invited_by' => $otherOwner->id,
    ]);

    $this
        ->actingAs($owner)
        ->delete(route('teams.invitations.destroy', [$team, $invitation]))
        ->assertNotFound();

    $this->assertDatabaseHas('team_invitations', [
        'id' => $invitation->id,
    ]);
});

test('tenant context hides memberships and invitations from other teams', function () {
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();
    $owner = User::factory()->create();
    $otherOwner = User::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $otherTeam->members()->attach($otherOwner, ['role' => TeamRole::Owner->value]);

    TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'invited_by' => $owner->id,
    ]);
    TeamInvitation::factory()->create([
        'team_id' => $otherTeam->id,
        'invited_by' => $otherOwner->id,
    ]);

    $context = app(TenantContext::class);
    $context->set($team);

    expect(Membership::query()->pluck('team_id')->unique()->all())->toBe([$team->id])
        ->and(TeamInvitation::query()->pluck('team_id')->unique()->all())->toBe([$team->id]);
});

test('missing tenant context cannot list tenant rows', function () {
    $team = Team::factory()->create();
    $owner = User::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'invited_by' => $owner->id,
    ]);

    $context = app(TenantContext::class);
    $context->requireIsolation();

    expect(Membership::query()->count())->toBe(0)
        ->and(TeamInvitation::query()->count())->toBe(0);
});

test('the dashboard still lists invitations that belong to other teams', function () {
    $owner = User::factory()->create(['name' => 'Taylor Otwell']);
    $invitedUser = User::factory()->create(['email' => 'invited@example.com']);
    $team = Team::factory()->create(['name' => 'Laravel Team']);

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    $invitation = TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'email' => 'invited@example.com',
        'invited_by' => $owner->id,
    ]);

    $this
        ->actingAs($invitedUser)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->has('pendingInvitations', 1)
            ->where('pendingInvitations.0.code', $invitation->code));
});
