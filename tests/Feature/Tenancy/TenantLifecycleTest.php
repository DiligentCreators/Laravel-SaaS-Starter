<?php

use App\Actions\Teams\ChangeTeamStatus;
use App\Enums\TeamRole;
use App\Enums\TenantStatus;
use App\Models\Team;
use App\Models\User;
use Illuminate\Validation\ValidationException;

test('new teams start active', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('teams.store'), [
            'name' => 'Northwind',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('teams', [
        'name' => 'Northwind',
        'status' => TenantStatus::Active->value,
    ]);
});

test('members cannot use tenant routes when the team is not active', function (string $state) {
    $user = User::factory()->create();
    $team = Team::factory()->{$state}()->create();

    $team->members()->attach($user, ['role' => TeamRole::Owner->value]);
    $user->switchTeam($team);

    $this
        ->actingAs($user)
        ->get(route('dashboard', $team))
        ->assertForbidden();
})->with(['suspended', 'deactivated', 'archived']);

test('guests are redirected to login before a suspended team is rejected', function () {
    $team = Team::factory()->suspended()->create();

    $this
        ->get(route('dashboard', $team))
        ->assertRedirect(route('login'));
});

test('a suspended team can be reactivated', function () {
    $team = Team::factory()->suspended()->create();

    $updated = app(ChangeTeamStatus::class)->handle($team, TenantStatus::Active);

    expect($updated->status)->toBe(TenantStatus::Active);

    $this->assertDatabaseHas('teams', [
        'id' => $team->id,
        'status' => TenantStatus::Active->value,
    ]);
});

test('an archived team cannot change status', function () {
    $team = Team::factory()->archived()->create();

    app(ChangeTeamStatus::class)->handle($team, TenantStatus::Active);
})->throws(ValidationException::class);

test('reactivated teams can open the dashboard again', function () {
    $user = User::factory()->create();
    $team = Team::factory()->suspended()->create();

    $team->members()->attach($user, ['role' => TeamRole::Owner->value]);
    $user->switchTeam($team);

    app(ChangeTeamStatus::class)->handle($team, TenantStatus::Active);

    $this
        ->actingAs($user)
        ->get(route('dashboard', $team->fresh()))
        ->assertOk();
});
