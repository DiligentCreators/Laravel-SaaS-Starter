<?php

use App\Enums\MembershipStatus;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;

test('a token can list the authenticated user teams', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['name' => 'Northwind']);
    $team->members()->attach($user, ['role' => TeamRole::Owner->value]);
    $token = $user->createToken('CLI', ['teams:read'])->plainTextToken;

    $response = $this
        ->withToken($token)
        ->getJson('/api/v1/teams')
        ->assertOk();

    $listedTeam = collect($response->json('data'))->firstWhere('slug', $team->slug);

    expect($listedTeam)->not->toBeNull()
        ->and($listedTeam['role'])->toBe(TeamRole::Owner->value);
});

test('suspended memberships are omitted from the team list', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($user, [
        'role' => TeamRole::Member->value,
        'status' => MembershipStatus::Suspended->value,
    ]);
    $token = $user->createToken('CLI', ['teams:read'])->plainTextToken;

    $response = $this
        ->withToken($token)
        ->getJson('/api/v1/teams')
        ->assertOk();

    expect(collect($response->json('data'))->pluck('slug'))
        ->not->toContain($team->slug)
        ->toContain($user->personalTeam()?->slug);
});

test('a token can read a team the user belongs to', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($user, ['role' => TeamRole::Member->value]);
    $token = $user->createToken('CLI', ['teams:read'])->plainTextToken;

    $this
        ->withToken($token)
        ->getJson('/api/v1/teams/'.$team->slug)
        ->assertOk()
        ->assertJsonPath('data.slug', $team->slug);
});

test('a token cannot read a team the user does not belong to', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $token = $user->createToken('CLI', ['teams:read'])->plainTextToken;

    $this
        ->withToken($token)
        ->getJson('/api/v1/teams/'.$team->slug)
        ->assertForbidden();
});

test('a token cannot read a suspended team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->suspended()->create();
    $team->members()->attach($user, ['role' => TeamRole::Owner->value]);
    $token = $user->createToken('CLI', ['teams:read'])->plainTextToken;

    $this
        ->withToken($token)
        ->getJson('/api/v1/teams/'.$team->slug)
        ->assertForbidden();
});

test('a token can read team entitlements', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($user, ['role' => TeamRole::Owner->value]);
    $token = $user->createToken('CLI', ['entitlements:read'])->plainTextToken;

    $this
        ->withToken($token)
        ->getJson('/api/v1/teams/'.$team->slug.'/entitlements')
        ->assertOk()
        ->assertJsonPath('data.plan.slug', 'free')
        ->assertJsonPath('data.seat_limit', 3);
});

test('a token without the teams ability cannot list teams', function () {
    $user = User::factory()->create();
    $token = $user->createToken('CLI', ['user:read'])->plainTextToken;

    $this
        ->withToken($token)
        ->getJson('/api/v1/teams')
        ->assertForbidden();
});
