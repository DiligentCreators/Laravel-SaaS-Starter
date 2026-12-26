<?php

use App\Models\ProductSetting;
use App\Models\User;
use App\Theme\ThemePresets;
use App\Theme\ThemeResolver;
use Inertia\Testing\AssertableInertia as Assert;

test('diligent red is the default theme preset and first appearance option', function () {
    $defaults = app(ThemePresets::class)->defaults();
    $options = app(ThemePresets::class)->options();

    expect($defaults['preset'])->toBe('diligent-red')
        ->and($defaults['light']['primary'])->toBe('#df163e')
        ->and($defaults['dark']['primary'])->toBe('#df163e')
        ->and($options[0]['value'])->toBe('diligent-red')
        ->and($options[1]['value'])->toBe('indigo')
        ->and($options[2]['value'])->toBe('emerald')
        ->and($options[3]['value'])->toBe('amber')
        ->and($options[4]['value'])->toBe('sky')
        ->and($options[5]['value'])->toBe('slate')
        ->and(collect($options)->pluck('value'))->not->toContain('rose')
        ->and(app(ThemeResolver::class)->centralTheme()['light']['primary'])->toBe('#df163e');
});

test('public pages inject diligent red brand tokens by default', function () {
    $this
        ->get(route('home'))
        ->assertOk()
        ->assertSee('--brand-primary:#df163e', false)
        ->assertSee('--primary:#df163e', false);
});

test('a saved custom central theme is not replaced by the diligent red default', function () {
    ProductSetting::factory()->create([
        'theme' => [
            'preset' => 'emerald',
            'light' => [
                'primary' => '#059669',
                'accent' => '#0ea5e9',
                'canvas' => '#fafafa',
                'sidebar' => '#f4f4f5',
            ],
            'dark' => [
                'primary' => '#10b981',
                'accent' => '#38bdf8',
                'canvas' => '#09090b',
                'sidebar' => '#18181b',
            ],
        ],
    ]);

    expect(app(ThemeResolver::class)->centralTheme()['light']['primary'])->toBe('#059669');
});

test('appearance settings expose diligent red as the default preset', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();

    $this
        ->actingAs($admin)
        ->get(route('platform.settings', ['tab' => 'appearance']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('appearance.defaults.preset', 'diligent-red')
            ->where('appearance.presets.0.value', 'diligent-red')
            ->where('appearance.presets.1.value', 'indigo'));
});
