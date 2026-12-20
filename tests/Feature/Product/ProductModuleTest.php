<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('shared product props include default module flags', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('dashboard', $user->currentTeam))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('product.identification', 'path')
            ->where('product.modules.billing', true)
            ->where('product.modules.domains', false)
            ->where('product.modules.socialite', false)
            ->where('product.modules.support', false)
            ->where('product.modules.sms', false)
            ->where('product.modules.realtime', false));
});

test('disabled billing module returns not found', function () {
    $user = User::factory()->create();

    config(['product.modules.billing' => false]);

    $this
        ->actingAs($user)
        ->get(route('billing.show', $user->currentTeam))
        ->assertNotFound();
});

test('disabled api module returns not found', function () {
    $this->getJson('/api/v1/user')->assertUnauthorized();

    config(['product.modules.api' => false]);

    $this->getJson('/api/v1/user')->assertNotFound();
});

test('disabled support module returns not found', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('support.index', $user->currentTeam))
        ->assertNotFound();
});
