<?php

use App\Enums\TeamRole;
use App\Models\Branch;
use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('team members can view assigned branches', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();
    $assigned = Branch::factory()->for($team)->create(['name' => 'Assigned', 'slug' => 'assigned']);
    $hidden = Branch::factory()->for($team)->create(['name' => 'Hidden', 'slug' => 'hidden']);

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $assigned->members()->attach($member, ['team_id' => $team->id]);
    $member->switchTeam($team);

    $this
        ->actingAs($member)
        ->get(route('branches.index', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('branches/index')
            ->has('branches', 1)
            ->where('branches.0.slug', 'assigned'));
});

test('members cannot view an unassigned branch', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();
    $branch = Branch::factory()->for($team)->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $member->switchTeam($team);

    $this
        ->actingAs($member)
        ->get(route('branches.show', [$team, $branch]))
        ->assertForbidden();
});

test('owners can create a branch', function () {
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

    $this->assertDatabaseHas('branches', [
        'team_id' => $team->id,
        'name' => 'Downtown',
        'slug' => 'downtown',
    ]);
});

test('members cannot create a branch', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $member->switchTeam($team);

    $this
        ->actingAs($member)
        ->post(route('branches.store', $team), [
            'name' => 'Downtown',
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('branches', [
        'team_id' => $team->id,
        'name' => 'Downtown',
    ]);
});

test('branch names are required', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->from(route('branches.index', $team))
        ->post(route('branches.store', $team), [
            'name' => '',
        ])
        ->assertRedirect(route('branches.index', $team))
        ->assertSessionHasErrors([
            'name' => 'The name field is required.',
        ]);
});

test('a branch from another team cannot be opened through the current team', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();
    $foreignBranch = Branch::factory()->for($otherTeam)->create(['slug' => 'foreign']);

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->get(route('branches.show', [$team, $foreignBranch->slug]))
        ->assertNotFound();
});

test('guests are redirected to login from the branches page', function () {
    $team = Team::factory()->create();

    $this
        ->get(route('branches.index', $team))
        ->assertRedirect(route('login'));
});

test('owners can assign a team member to a branch', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();
    $branch = Branch::factory()->for($team)->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->post(route('branches.members.store', [$team, $branch]), [
            'user_id' => $member->id,
        ])
        ->assertRedirect(route('branches.show', [$team, $branch]));

    $this->assertDatabaseHas('branch_members', [
        'branch_id' => $branch->id,
        'user_id' => $member->id,
        'team_id' => $team->id,
    ]);
});

test('users outside the team cannot be assigned to a branch', function () {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    $team = Team::factory()->create();
    $branch = Branch::factory()->for($team)->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->from(route('branches.show', [$team, $branch]))
        ->post(route('branches.members.store', [$team, $branch]), [
            'user_id' => $outsider->id,
        ])
        ->assertRedirect(route('branches.show', [$team, $branch]))
        ->assertSessionHasErrors([
            'user_id' => 'The selected user is not a member of this team.',
        ]);

    $this->assertDatabaseMissing('branch_members', [
        'branch_id' => $branch->id,
        'user_id' => $outsider->id,
    ]);
});

test('creating a team also creates a default branch', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('teams.store'), [
            'name' => 'Northwind',
        ])
        ->assertRedirect();

    $team = Team::query()->where('name', 'Northwind')->first();

    expect($team)->not->toBeNull();

    $this->assertDatabaseHas('branches', [
        'team_id' => $team->id,
        'name' => 'Main',
        'slug' => 'main',
        'is_default' => true,
    ]);
});
