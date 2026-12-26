<?php

use App\Enums\TeamRole;
use App\Enums\ThemeMode;
use App\Models\ProductSetting;
use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('workspace appearance reports a saved custom override instead of inherit', function () {
    ProductSetting::factory()->create();

    $owner = User::factory()->withoutTeam()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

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
        ->actingAs($owner->fresh())
        ->get(route('team-settings.edit', ['current_team' => $team, 'tab' => 'appearance']))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-cache, private')
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant-settings/edit')
            ->where('tab', 'appearance')
            ->where('theme.mode', 'custom')
            ->where('theme.stored.preset', 'emerald')
            ->where('theme.stored.light.primary', '#059669')
            ->where('theme.allowOverride', true)
            ->where('currentTeam.accentColor', '#059669'));
});

test('workspace appearance reports inherit immediately after restoring the central default', function () {
    ProductSetting::factory()->create();

    $owner = User::factory()->withoutTeam()->create();
    $team = Team::factory()->create([
        'theme_mode' => ThemeMode::Custom,
        'theme' => [
            'preset' => 'emerald',
            'light' => [
                'primary' => '#059669',
                'accent' => '#0ea5e9',
            ],
        ],
    ]);
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->patch(route('team-settings.theme', $team), [
            'theme_mode' => ThemeMode::Inherit->value,
        ])
        ->assertRedirect(route('team-settings.edit', [
            'current_team' => $team,
            'tab' => 'appearance',
        ]));

    $this
        ->actingAs($owner->fresh())
        ->get(route('team-settings.edit', ['current_team' => $team, 'tab' => 'appearance']))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-cache, private')
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant-settings/edit')
            ->where('tab', 'appearance')
            ->where('theme.mode', 'inherit')
            ->where('currentTeam.accentColor', '#df163e'));
});

test('workspace appearance reports inherit before a custom override is saved', function () {
    ProductSetting::factory()->create();

    $owner = User::factory()->withoutTeam()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->get(route('team-settings.edit', ['current_team' => $team, 'tab' => 'appearance']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant-settings/edit')
            ->where('tab', 'appearance')
            ->where('theme.mode', 'inherit'));
});
