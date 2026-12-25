<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

$publicPages = [
    ['home', 'welcome'],
    ['privacy', 'privacy'],
    ['terms', 'terms'],
    ['contact', 'contact'],
];

test('guests do not receive central or workspace props on public pages', function (string $route, string $component) {
    $this
        ->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->missing('central')
            ->where('auth.permissions', [])
            ->where('navigation.showWorkspaceSwitcher', false)
            ->missing('navigation.isPlatformAdmin'));
})->with($publicPages);

test('tenant users do not receive central or workspace navigation on public pages', function (string $route, string $component) {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->missing('central')
            ->where('auth.permissions', [])
            ->where('navigation.showWorkspaceSwitcher', false)
            ->missing('navigation.isPlatformAdmin')
            ->where('auth.user.id', $user->id));
})->with($publicPages);

test('platform admins may receive the central prop on public pages', function (string $route, string $component) {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('central.prefix', 'platform')
            ->where('auth.permissions', [])
            ->where('navigation.showWorkspaceSwitcher', false)
            ->missing('navigation.isPlatformAdmin'));
})->with($publicPages);

test('tenant workspace pages still share permissions and hide central from non admins', function () {
    $user = User::factory()->create();
    $team = $user->currentTeam;

    $this
        ->actingAs($user)
        ->get(route('dashboard', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->missing('central')
            ->has('auth.permissions')
            ->where('navigation.showWorkspaceSwitcher', true));
});
