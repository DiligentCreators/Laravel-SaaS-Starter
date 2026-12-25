<?php

use App\Models\ProductSetting;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('a reserved central prefix submitted from general settings returns to that tab with the error', function (string $prefix) {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();

    $settingsUrl = route('platform.settings', ['tab' => 'general']);

    $payload = [
        'product_name' => 'Demo SaaS',
        'central_prefix' => $prefix,
        'confirm_prefix' => $prefix,
        'identification' => 'path',
        'central_domain' => 'laravel-saas-starter.test',
        'domain_verification_prefix' => '_dc-foundation',
        'modules' => [
            'billing' => '1',
            'branches' => '1',
            'files' => '1',
            'notifications' => '1',
            'audit' => '1',
            'api' => '1',
            'platform' => '1',
            'domains' => '0',
            'socialite' => '0',
            'sms' => '0',
            'support' => '0',
            'realtime' => '0',
        ],
        'sms_driver' => 'log',
        'cashier_currency' => 'usd',
        'demo_enabled' => '0',
    ];

    $this
        ->actingAs($admin)
        ->from($settingsUrl)
        ->put(route('platform.product.update'), $payload)
        ->assertRedirect($settingsUrl)
        ->assertSessionHasErrors(['central_prefix' => 'This prefix is reserved.']);

    expect(ProductSetting::query()->first()?->central_prefix)->toBe('platform');

    $this
        ->actingAs($admin)
        ->from($settingsUrl)
        ->followingRedirects()
        ->put(route('platform.product.update'), $payload)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/settings/index')
            ->where('tab', 'general')
            ->has('errors')
            ->where('errors.central_prefix', 'This prefix is reserved.'));
})->with([
    'login' => ['login'],
    'dashboard' => ['dashboard'],
]);

test('a successful product settings save returns to the submitting settings tab', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.settings', ['tab' => 'routing']))
        ->put(route('platform.product.update'), [
            'product_name' => 'Demo SaaS',
            'central_prefix' => 'platform',
            'identification' => 'path',
            'central_domain' => 'laravel-saas-starter.test',
            'domain_verification_prefix' => '_dc-foundation',
            'modules' => [
                'billing' => '1',
                'branches' => '1',
                'files' => '1',
                'notifications' => '1',
                'audit' => '1',
                'api' => '1',
                'platform' => '1',
                'domains' => '0',
                'socialite' => '0',
                'sms' => '0',
                'support' => '0',
                'realtime' => '0',
            ],
            'sms_driver' => 'log',
            'cashier_currency' => 'usd',
            'demo_enabled' => '0',
        ])
        ->assertRedirect(route('platform.settings', ['tab' => 'routing']));
});

test('the general settings tab skips billing analytics while the billing tab includes them', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();

    $this
        ->actingAs($admin)
        ->get(route('platform.settings', ['tab' => 'general']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/settings/index')
            ->where('tab', 'general')
            ->has('product.settings')
            ->where('billing.analytics', null));

    $this
        ->actingAs($admin)
        ->get(route('platform.settings', ['tab' => 'billing']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/settings/index')
            ->where('tab', 'billing')
            ->has('billing.analytics.subscriptions')
            ->has('billing.analytics.invoices')
            ->has('billing.analytics.topPlans')
            ->has('billing.analytics.topModules'));
});
