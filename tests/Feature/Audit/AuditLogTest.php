<?php

use App\Enums\TeamRole;
use App\Models\AuditLog;
use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('creating a branch records an audit event', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->post(route('branches.store', $team), [
            'name' => 'Downtown',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('audit_logs', [
        'team_id' => $team->id,
        'user_id' => $owner->id,
        'action' => 'branch.created',
    ]);
});

test('owners can view the team audit log', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    AuditLog::query()->create([
        'team_id' => $team->id,
        'user_id' => $owner->id,
        'action' => 'branch.created',
    ]);

    $this
        ->actingAs($owner)
        ->get(route('audit.index', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('audit/index')
            ->has('logs', 1)
            ->where('logs.0.action', 'branch.created'));
});

test('members cannot view the team audit log', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $member->switchTeam($team);

    $this
        ->actingAs($member)
        ->get(route('audit.index', $team))
        ->assertForbidden();
});

test('owners cannot view another team audit log', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    $this
        ->actingAs($owner)
        ->get(route('audit.index', $otherTeam))
        ->assertForbidden();
});

test('the audit log does not include events from another team', function () {
    $owner = User::factory()->create();
    $otherOwner = User::factory()->create();
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $otherTeam->members()->attach($otherOwner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    AuditLog::query()->create([
        'team_id' => $team->id,
        'user_id' => $owner->id,
        'action' => 'branch.created',
    ]);
    AuditLog::query()->create([
        'team_id' => $otherTeam->id,
        'user_id' => $otherOwner->id,
        'action' => 'file.uploaded',
    ]);

    $this
        ->actingAs($owner)
        ->get(route('audit.index', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('audit/index')
            ->has('logs', 1)
            ->where('logs.0.action', 'branch.created'));
});

test('guests are redirected to login from the audit log', function () {
    $team = Team::factory()->create();

    $this
        ->get(route('audit.index', $team))
        ->assertRedirect(route('login'));
});
