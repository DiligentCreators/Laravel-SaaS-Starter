<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests do not receive the central admin url on public and auth pages', function (string $route) {
    $this
        ->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->missing('product.centralPrefix')
            ->missing('product.centralUrl')
            ->missing('central'));
})->with([
    'home',
    'privacy',
    'terms',
    'contact',
    'login',
    'register',
    'password.request',
]);

test('tenant users do not receive the central admin url', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('dashboard', $user->currentTeam))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->missing('product.centralPrefix')
            ->missing('product.centralUrl')
            ->missing('central'));
});

test('platform admins still receive the central admin url', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->get(route('platform.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->missing('product.centralPrefix')
            ->missing('product.centralUrl')
            ->where('central.prefix', 'platform')
            ->has('central.url'));
});
