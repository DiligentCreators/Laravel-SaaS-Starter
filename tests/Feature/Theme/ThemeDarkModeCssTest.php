<?php

use App\Enums\TeamRole;
use App\Enums\ThemeMode;
use App\Models\ProductSetting;
use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{0: string, 1: string}
 */
function brandThemeModeCss(string $html): array
{
    preg_match('/html:root\{([^}]*)\}html\.dark\{([^}]*)\}/', $html, $matches);

    return [$matches[1] ?? '', $matches[2] ?? ''];
}

test('custom workspace theme with a light primary and null dark applies that primary in html.dark', function () {
    ProductSetting::factory()->create();

    $owner = User::factory()->create();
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
        ->assertRedirect();

    expect($team->fresh()->theme['dark'])->toBeNull();

    $response = $this
        ->actingAs($owner)
        ->get(route('dashboard', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('theme.source', 'workspace')
            ->where('theme.light.primary', '#059669')
            ->where('theme.dark.primary', '#059669'));

    [$lightCss, $darkCss] = brandThemeModeCss($response->getContent());

    expect($lightCss)->toContain('--brand-primary:#059669')
        ->and($darkCss)->toContain('--brand-primary:#059669')
        ->and($darkCss)->toContain('--primary:#059669')
        ->and($darkCss)->toContain('--sidebar-primary:#059669')
        ->and($darkCss)->not->toContain('--brand-primary:#df163e');
});

test('inherited and default themes keep diligent red in the html.dark rule', function () {
    ProductSetting::factory()->create();

    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $home = $this->get(route('home'))->assertOk();
    [, $homeDarkCss] = brandThemeModeCss($home->getContent());

    $dashboard = $this
        ->actingAs($owner)
        ->get(route('dashboard', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('theme.source', 'central')
            ->where('theme.dark.primary', '#df163e'));

    [, $dashboardDarkCss] = brandThemeModeCss($dashboard->getContent());

    expect($homeDarkCss)->toContain('--brand-primary:#df163e')
        ->and($dashboardDarkCss)->toContain('--brand-primary:#df163e')
        ->and($dashboardDarkCss)->toContain('--brand-primary-soft:#3a1920')
        ->and($dashboardDarkCss)->toContain('--brand-primary-text:#fb7185')
        ->and($dashboardDarkCss)->toContain('--brand-ring:#fb7185');
});

test('explicit workspace dark overrides still win over the light primary', function () {
    ProductSetting::factory()->create();

    $owner = User::factory()->create();
    $team = Team::factory()->create([
        'theme_mode' => ThemeMode::Custom,
        'theme' => [
            'preset' => 'emerald',
            'light' => [
                'primary' => '#059669',
                'accent' => '#0ea5e9',
            ],
            'dark' => [
                'primary' => '#10b981',
                'accent' => '#38bdf8',
                'canvas' => '#09090b',
                'sidebar' => '#18181b',
            ],
        ],
    ]);
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $response = $this
        ->actingAs($owner)
        ->get(route('dashboard', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('theme.source', 'workspace')
            ->where('theme.light.primary', '#059669')
            ->where('theme.dark.primary', '#10b981'));

    [$lightCss, $darkCss] = brandThemeModeCss($response->getContent());

    expect($lightCss)->toContain('--brand-primary:#059669')
        ->and($darkCss)->toContain('--brand-primary:#10b981');
});

test('central custom theme with a light primary and null dark applies that primary in html.dark', function () {
    ProductSetting::factory()->create([
        'theme' => [
            'preset' => 'emerald',
            'light' => [
                'primary' => '#059669',
                'accent' => '#0ea5e9',
                'canvas' => '#fafafa',
                'sidebar' => '#f4f4f5',
            ],
            'dark' => null,
        ],
    ]);

    $response = $this->get(route('home'))->assertOk();
    [$lightCss, $darkCss] = brandThemeModeCss($response->getContent());

    expect($lightCss)->toContain('--brand-primary:#059669')
        ->and($darkCss)->toContain('--brand-primary:#059669')
        ->and($darkCss)->not->toContain('--brand-primary:#df163e');
});
