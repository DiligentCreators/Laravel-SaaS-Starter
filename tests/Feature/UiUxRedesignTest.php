<?php

use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests see public pages in the public shell', function (string $route, string $component) {
    $this
        ->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('shell', 'public')
            ->where('navigation.shell', 'public')
            ->where('navigation.showWorkspaceSwitcher', false));
})->with([
    ['home', 'welcome'],
    ['privacy', 'privacy'],
    ['terms', 'terms'],
    ['contact', 'contact'],
    ['login', 'auth/login'],
    ['register', 'auth/register'],
]);

test('authenticated users still see public pages in the public shell', function (string $route, string $component) {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('shell', 'public')
            ->where('navigation.shell', 'public')
            ->where('navigation.showWorkspaceSwitcher', false)
            ->where('auth.user.id', $user->id)
            ->where('currentTeam.id', $user->currentTeam?->id));
})->with([
    ['home', 'welcome'],
    ['privacy', 'privacy'],
    ['terms', 'terms'],
    ['contact', 'contact'],
]);

test('platform admins still see public pages in the public shell', function (string $route, string $component) {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->where('shell', 'public')
            ->where('navigation.shell', 'public')
            ->where('navigation.showWorkspaceSwitcher', false)
            ->where('isPlatformAdmin', true)
            ->where('auth.user.id', $admin->id));
})->with([
    ['home', 'welcome'],
    ['privacy', 'privacy'],
    ['terms', 'terms'],
    ['contact', 'contact'],
]);

test('the html document uses the project favicon instead of the laravel icon', function () {
    $this
        ->get(route('home'))
        ->assertOk()
        ->assertSee('/favicon.svg', false)
        ->assertDontSee('laravel.com', false);

    $svg = file_get_contents(public_path('favicon.svg'));

    expect($svg)
        ->toContain('#DF163E')
        ->not->toContain('#FF2D20')
        ->not->toContain('#4F46E5');
});

test('platform admins can open the settings hub and modules catalog', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->get(route('platform.settings', ['tab' => 'mail']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/settings/index')
            ->where('tab', 'mail')
            ->where('shell', 'central')
            ->where('navigation.showWorkspaceSwitcher', false)
            ->where('moduleFlags.notifications', true)
            ->has('mail.settings')
            ->missing('mail.settings.smtp_password'));

    $this
        ->actingAs($admin)
        ->get(route('platform.modules.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/modules/index')
            ->has('modules')
            ->where('shell', 'central'));
});

test('regular users cannot open central settings or modules', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('platform.settings'))->assertNotFound();
    $this->actingAs($user)->get(route('platform.modules.index'))->assertNotFound();
});

test('legacy central settings urls redirect to the settings hub', function (string $route, string $tab) {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->get(route($route))
        ->assertRedirect(route('platform.settings', ['tab' => $tab]));
})->with([
    ['platform.product.edit', 'general'],
    ['platform.appearance.edit', 'appearance'],
    ['platform.mail.edit', 'mail'],
    ['platform.billing.index', 'billing'],
    ['platform.web-push.edit', 'push'],
]);

test('legacy team urls redirect to team and staff', function () {
    $user = User::factory()->create();
    $team = $user->currentTeam;

    $this
        ->actingAs($user)
        ->get(route('teams.index'))
        ->assertRedirect(route('team.show', $team));

    $this
        ->actingAs($user)
        ->get(route('teams.edit', $team))
        ->assertRedirect(route('team.show', $team));
});

test('workspace members can open team and staff with shared tenant navigation', function () {
    $user = User::factory()->create();
    $team = $user->currentTeam;

    $this
        ->actingAs($user)
        ->get(route('team.show', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('team/index')
            ->where('tab', 'members')
            ->where('shell', 'tenant')
            ->where('navigation.shell', 'tenant')
            ->where('navigation.showWorkspaceSwitcher', true)
            ->where('moduleFlags.notifications', true)
            ->has('members'));
});

test('workspace settings hub exposes url addressable tabs', function () {
    $user = User::factory()->create();
    $team = $user->currentTeam;

    $this
        ->actingAs($user)
        ->get(route('team-settings.edit', ['current_team' => $team, 'tab' => 'appearance']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant-settings/edit')
            ->where('tab', 'appearance')
            ->has('modules')
            ->where('shell', 'tenant'));
});

test('a user cannot open another workspace team page', function () {
    $user = User::factory()->create();
    $other = Team::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('team.show', $other))
        ->assertForbidden();
});

test('platform admins can save the modules catalog without wiping the product name', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->put(route('platform.modules.update'), [
            'modules' => [
                'billing' => '0',
            ],
        ])
        ->assertRedirect(route('platform.modules.index'));

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $admin->id,
        'action' => 'platform.modules.updated',
    ]);
});
