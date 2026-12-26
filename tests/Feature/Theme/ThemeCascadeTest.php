<?php

use App\Enums\TeamRole;
use App\Enums\ThemeMode;
use App\Models\ProductSetting;
use App\Models\Team;
use App\Models\User;
use App\Theme\ThemeResolver;
use App\Theme\ThemeTokens;
use Inertia\Testing\AssertableInertia as Assert;

function appearancePayload(array $overrides = []): array
{
    return [
        'preset' => 'indigo',
        'light_primary' => '#4f46e5',
        'light_accent' => '#0ea5e9',
        'light_canvas' => '#fafafa',
        'light_sidebar' => '#f4f4f5',
        'dark_primary' => '#6366f1',
        'dark_accent' => '#38bdf8',
        'dark_canvas' => '#09090b',
        'dark_sidebar' => '#18181b',
        'allow_workspace_theme_override' => '1',
        ...$overrides,
    ];
}

function workspaceOwner(): array
{
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    return [$owner, $team];
}

test('platform admins can save the central theme', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();

    $this
        ->actingAs($admin)
        ->put(route('platform.appearance.update'), appearancePayload([
            'preset' => 'emerald',
            'light_primary' => '#059669',
        ]))
        ->assertRedirect(route('platform.appearance.edit'));

    $settings = ProductSetting::query()->first();

    expect($settings?->theme['preset'])->toBe('emerald')
        ->and($settings?->theme['light']['primary'])->toBe('#059669')
        ->and($settings?->allow_workspace_theme_override)->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $admin->id,
        'action' => 'platform.theme.updated',
    ]);
});

test('central theme changes cascade to inheriting workspaces', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();
    [$owner, $team] = workspaceOwner();

    $this
        ->actingAs($admin)
        ->put(route('platform.appearance.update'), appearancePayload([
            'light_primary' => '#e11d48',
            'preset' => 'rose',
        ]))
        ->assertRedirect();

    $this
        ->actingAs($owner)
        ->get(route('dashboard', $team))
        ->assertOk()
        ->assertSee('id="brand-theme"', false)
        ->assertSee('--brand-primary:#e11d48', false)
        ->assertInertia(fn (Assert $page) => $page
            ->where('theme.source', 'central')
            ->where('theme.light.primary', '#e11d48'));
});

test('custom workspaces keep their colors when central changes', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();
    [$owner, $team] = workspaceOwner();

    $this
        ->actingAs($owner)
        ->patch(route('team-settings.theme', $team), [
            'theme_mode' => ThemeMode::Custom->value,
            'preset' => 'emerald',
            'light_primary' => '#059669',
            'light_accent' => '#0ea5e9',
        ])
        ->assertRedirect(route('team-settings.edit', [
            'current_team' => $team,
            'tab' => 'appearance',
        ]));

    $this
        ->actingAs($admin)
        ->put(route('platform.appearance.update'), appearancePayload([
            'light_primary' => '#e11d48',
            'preset' => 'rose',
        ]))
        ->assertRedirect();

    $this
        ->actingAs($owner)
        ->get(route('dashboard', $team))
        ->assertOk()
        ->assertSee('--brand-primary:#059669', false)
        ->assertInertia(fn (Assert $page) => $page
            ->where('theme.source', 'workspace')
            ->where('theme.light.primary', '#059669'));
});

test('workspace themes stay isolated from each other', function () {
    ProductSetting::factory()->create();
    [$ownerA, $teamA] = workspaceOwner();
    [$ownerB, $teamB] = workspaceOwner();

    $this
        ->actingAs($ownerA)
        ->patch(route('team-settings.theme', $teamA), [
            'theme_mode' => ThemeMode::Custom->value,
            'preset' => 'emerald',
            'light_primary' => '#059669',
        ])
        ->assertRedirect();

    $this
        ->actingAs($ownerB)
        ->get(route('dashboard', $teamB))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('theme.source', 'central')
            ->where('theme.light.primary', '#df163e'));
});

test('disabling overrides falls back to central and re-enabling restores custom themes', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();
    [$owner, $team] = workspaceOwner();

    $this
        ->actingAs($owner)
        ->patch(route('team-settings.theme', $team), [
            'theme_mode' => ThemeMode::Custom->value,
            'preset' => 'emerald',
            'light_primary' => '#059669',
        ])
        ->assertRedirect();

    $this
        ->actingAs($admin)
        ->put(route('platform.appearance.update'), appearancePayload([
            'allow_workspace_theme_override' => '0',
        ]))
        ->assertRedirect();

    $this
        ->actingAs($owner)
        ->get(route('dashboard', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('theme.source', 'central')
            ->where('theme.light.primary', '#4f46e5')
            ->where('theme.allowWorkspaceOverride', false));

    expect($team->fresh()->theme['light']['primary'])->toBe('#059669');

    $this
        ->actingAs($admin)
        ->put(route('platform.appearance.update'), appearancePayload([
            'allow_workspace_theme_override' => '1',
        ]))
        ->assertRedirect();

    $this
        ->actingAs($owner)
        ->get(route('dashboard', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('theme.source', 'workspace')
            ->where('theme.light.primary', '#059669'));
});

test('invalid and css injection theme values are rejected', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.appearance.edit'))
        ->put(route('platform.appearance.update'), appearancePayload([
            'light_primary' => '#4f46e5; } body { background: red',
        ]))
        ->assertRedirect(route('platform.appearance.edit'))
        ->assertSessionHasErrors([
            'light_primary' => 'Enter a color as #rgb, #rrggbb, or oklch().',
        ]);
});

test('oklch colors are accepted and normalized', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();

    $this
        ->actingAs($admin)
        ->put(route('platform.appearance.update'), appearancePayload([
            'light_primary' => 'oklch(0.55 0.2 270)',
        ]))
        ->assertRedirect(route('platform.appearance.edit'));

    expect(ProductSetting::query()->first()?->theme['light']['primary'])->toStartWith('#');
});

test('public pages use the central theme and include the head style tag', function () {
    ProductSetting::factory()->create([
        'theme' => [
            'preset' => 'sky',
            'light' => [
                'primary' => '#0284c7',
                'accent' => '#0ea5e9',
                'canvas' => '#fafafa',
                'sidebar' => '#f4f4f5',
            ],
        ],
    ]);

    $resolved = app(ThemeResolver::class)->centralTheme();
    $primary = app(ThemeTokens::class)->resolve($resolved)['light']['primary'];

    $this
        ->get(route('home'))
        ->assertOk()
        ->assertSee('id="brand-theme"', false)
        ->assertSee('--brand-primary:'.$primary, false)
        ->assertInertia(fn (Assert $page) => $page
            ->where('theme.source', 'central')
            ->where('theme.light.primary', $primary));
});

test('signed-in public and auth pages keep the central theme', function () {
    ProductSetting::factory()->create([
        'theme' => [
            'preset' => 'rose',
            'light' => [
                'primary' => '#e11d48',
                'accent' => '#0ea5e9',
                'canvas' => '#fafafa',
                'sidebar' => '#f4f4f5',
            ],
        ],
    ]);
    [$owner, $team] = workspaceOwner();

    $this
        ->actingAs($owner)
        ->patch(route('team-settings.theme', $team), [
            'theme_mode' => ThemeMode::Custom->value,
            'preset' => 'emerald',
            'light_primary' => '#059669',
        ])
        ->assertRedirect();

    $this
        ->actingAs($owner)
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('theme.source', 'central')
            ->where('theme.light.primary', '#e11d48'));

    $this
        ->post(route('logout'))
        ->assertRedirect();

    $this
        ->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('theme.source', 'central')
            ->where('theme.light.primary', '#e11d48'));
});

test('regular users cannot update the central theme', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->put(route('platform.appearance.update'), appearancePayload())
        ->assertNotFound();
});

test('workspaces cannot save a custom theme when overrides are disabled', function () {
    ProductSetting::factory()->create([
        'allow_workspace_theme_override' => false,
    ]);
    [$owner, $team] = workspaceOwner();

    $this
        ->actingAs($owner)
        ->patch(route('team-settings.theme', $team), [
            'theme_mode' => ThemeMode::Custom->value,
            'preset' => 'emerald',
            'light_primary' => '#059669',
        ])
        ->assertForbidden();
});

test('members cannot update a workspace theme', function () {
    ProductSetting::factory()->create();
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $member->switchTeam($team);

    $this
        ->actingAs($member)
        ->patch(route('team-settings.theme', $team), [
            'theme_mode' => ThemeMode::Custom->value,
            'preset' => 'emerald',
            'light_primary' => '#059669',
        ])
        ->assertForbidden();
});

test('workspace theme updates are audit logged', function () {
    ProductSetting::factory()->create();
    [$owner, $team] = workspaceOwner();

    $this
        ->actingAs($owner)
        ->patch(route('team-settings.theme', $team), [
            'theme_mode' => ThemeMode::Custom->value,
            'preset' => 'slate',
            'light_primary' => '#334155',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('audit_logs', [
        'team_id' => $team->id,
        'user_id' => $owner->id,
        'action' => 'team.theme.updated',
    ]);
});

test('central shell pages keep the central theme even for platform admins with a workspace', function () {
    ProductSetting::factory()->create([
        'theme' => [
            'preset' => 'rose',
            'light' => [
                'primary' => '#e11d48',
                'accent' => '#0ea5e9',
                'canvas' => '#fafafa',
                'sidebar' => '#f4f4f5',
            ],
        ],
    ]);
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->followingRedirects()
        ->get(route('platform.appearance.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/settings/index')
            ->where('tab', 'appearance')
            ->where('theme.source', 'central')
            ->where('theme.light.primary', '#e11d48'));
});

test('theme resolver uses app defaults when no product settings exist', function () {
    $resolved = app(ThemeResolver::class)->centralTheme();

    expect($resolved['light']['primary'])->toBe('#df163e');
});
