<?php

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;

test('user can delete their account and personal team', function () {
    $user = User::factory()->create();
    $personalTeam = $user->personalTeam();

    $response = $this
        ->actingAs($user)
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('home'));

    $this->assertGuest();
    expect($user->fresh())->toBeNull();
    $this->assertSoftDeleted($personalTeam);
});

test('user cannot delete their account while they own a shared team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($user, ['role' => TeamRole::Owner->value]);

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasErrors([
            'account' => 'Transfer ownership or delete teams you own before deleting your account.',
        ])
        ->assertRedirect(route('profile.edit'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh())->not->toBeNull();
    expect($team->fresh())->not->toBeNull();
});

test('user cannot delete their account while their personal team has other members', function () {
    $user = User::factory()->create();
    $member = User::factory()->create();
    $personalTeam = $user->personalTeam();

    $personalTeam->members()->attach($member, ['role' => TeamRole::Member->value]);

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasErrors('account')
        ->assertRedirect(route('profile.edit'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh())->not->toBeNull();
});
