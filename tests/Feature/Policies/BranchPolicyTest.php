<?php

use App\Enums\TeamRole;
use App\Models\Branch;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('owners and admins can manage branches', function (TeamRole $role) {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $branch = Branch::factory()->for($team)->create();

    $team->members()->attach($user, ['role' => $role->value]);

    expect(Gate::forUser($user)->allows('create', [Branch::class, $team]))->toBeTrue()
        ->and(Gate::forUser($user)->allows('update', $branch))->toBeTrue()
        ->and(Gate::forUser($user)->allows('delete', $branch))->toBeTrue()
        ->and(Gate::forUser($user)->allows('view', $branch))->toBeTrue();
})->with([TeamRole::Owner, TeamRole::Admin]);

test('members can view only assigned branches', function () {
    $member = User::factory()->create();
    $team = Team::factory()->create();
    $assigned = Branch::factory()->for($team)->create();
    $unassigned = Branch::factory()->for($team)->create();

    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $assigned->members()->attach($member, ['team_id' => $team->id]);

    expect(Gate::forUser($member)->allows('view', $assigned))->toBeTrue()
        ->and(Gate::forUser($member)->allows('view', $unassigned))->toBeFalse()
        ->and(Gate::forUser($member)->allows('create', [Branch::class, $team]))->toBeFalse()
        ->and(Gate::forUser($member)->allows('update', $assigned))->toBeFalse();
});

test('the default branch cannot be deleted', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $branch = Branch::factory()->for($team)->default()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    expect(Gate::forUser($owner)->allows('delete', $branch))->toBeFalse();
});
