<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to login from the api tokens page', function () {
    $this
        ->get(route('api-tokens.index'))
        ->assertRedirect(route('login'));
});

test('the api tokens page requires password confirmation', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('api-tokens.index'))
        ->assertRedirect(route('password.confirm'));
});

test('the api tokens page is displayed after password confirmation', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('api-tokens.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/api-tokens')
            ->has('tokens')
            ->has('abilities', 3));
});

test('users can create an api token from settings', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('api-tokens.store'), [
            'token_name' => 'Laptop',
            'abilities' => ['user:read', 'teams:read'],
        ])
        ->assertRedirect(route('api-tokens.index'))
        ->assertSessionHas('plainTextToken');

    expect($user->tokens()->where('name', 'Laptop')->exists())->toBeTrue();
});

test('users cannot create an api token without abilities', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->from(route('api-tokens.index'))
        ->post(route('api-tokens.store'), [
            'token_name' => 'Laptop',
        ])
        ->assertRedirect(route('api-tokens.index'))
        ->assertSessionHasErrors('abilities');
});

test('users can revoke their own api token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('Laptop', ['user:read'])->accessToken;

    $this
        ->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('api-tokens.destroy', $token->id))
        ->assertRedirect(route('api-tokens.index'));

    expect($user->tokens()->count())->toBe(0);
});

test('users cannot revoke another users api token', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $token = $other->createToken('Laptop', ['user:read'])->accessToken;

    $this
        ->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('api-tokens.destroy', $token->id))
        ->assertNotFound();

    expect($other->tokens()->count())->toBe(1);
});
