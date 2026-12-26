<?php

use App\Enums\TenantIdentification;
use App\Models\ProductSetting;
use App\Models\User;
use App\Product\ApplyProductSettings;
use App\Support\Product;
use Inertia\Testing\AssertableInertia as Assert;

test('platform admins can view product settings', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->followingRedirects()
        ->get(route('platform.product.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/settings/index')
            ->where('tab', 'general')
            ->has('product.settings')
            ->has('product.modules')
            ->missing('product.settings.stripe_secret')
            ->missing('product.settings.google_client_secret')
            ->missing('product.settings.reverb_app_secret'));
});

test('regular users cannot view product settings', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('platform.product.edit'))
        ->assertNotFound();
});

test('guests are redirected to login from product settings', function () {
    $this
        ->get(route('platform.product.edit'))
        ->assertRedirect(route('login'));
});

test('platform admins can enable support and socialite from the ui', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->put(route('platform.product.update'), [
            'product_name' => 'Demo SaaS',
            'identification' => TenantIdentification::Path->value,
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
                'socialite' => '1',
                'sms' => '1',
                'support' => '1',
                'realtime' => '0',
            ],
            'support_address' => 'support@example.com',
            'sms_driver' => 'log',
            'cashier_currency' => 'usd',
            'demo_enabled' => '0',
        ])
        ->assertRedirect(route('platform.settings', ['tab' => 'general']));

    $settings = ProductSetting::query()->first();

    expect($settings)->not->toBeNull()
        ->and($settings->product_name)->toBe('Demo SaaS')
        ->and($settings->modules['support'])->toBeTrue()
        ->and($settings->modules['socialite'])->toBeTrue()
        ->and($settings->modules['platform'])->toBeTrue()
        ->and($settings->support_address)->toBe('support@example.com');

    expect(Product::moduleEnabled('support'))->toBeTrue()
        ->and(Product::moduleEnabled('socialite'))->toBeTrue()
        ->and(config('product.name'))->toBe('Demo SaaS')
        ->and(config('product.support.address'))->toBe('support@example.com');

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $admin->id,
        'action' => 'platform.product.settings.updated',
    ]);
});

test('product settings keep the platform module enabled', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->put(route('platform.product.update'), [
            'product_name' => 'Demo SaaS',
            'identification' => TenantIdentification::Path->value,
            'central_domain' => 'laravel-saas-starter.test',
            'domain_verification_prefix' => '_dc-foundation',
            'modules' => [
                'billing' => '1',
                'branches' => '1',
                'files' => '1',
                'notifications' => '1',
                'audit' => '1',
                'api' => '1',
                'platform' => '0',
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
        ->assertRedirect(route('platform.settings', ['tab' => 'general']));

    expect(ProductSetting::query()->first()?->modules['platform'])->toBeTrue()
        ->and(Product::moduleEnabled('platform'))->toBeTrue();
});

test('product settings require a product name and identification mode', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.product.edit'))
        ->put(route('platform.product.update'), [])
        ->assertRedirect(route('platform.settings', ['tab' => 'general']))
        ->assertSessionHasErrors([
            'product_name' => 'Enter the product name.',
            'identification' => 'Choose a workspace routing mode.',
            'central_domain' => 'Enter the central domain.',
            'domain_verification_prefix' => 'Enter the domain verification prefix.',
            'cashier_currency' => 'Enter the billing currency.',
            'sms_driver' => 'Choose an SMS driver.',
        ]);
});

test('changing the workspace routing mode requires typing SWITCH', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.settings', ['tab' => 'routing']))
        ->put(route('platform.product.update'), [
            'product_name' => 'Demo SaaS',
            'identification' => TenantIdentification::Subdomain->value,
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
        ->assertRedirect(route('platform.settings', ['tab' => 'routing']))
        ->assertSessionHasErrors([
            'confirm_routing' => 'Type SWITCH to confirm the workspace routing mode change.',
        ]);
});

test('invalid tenant identification is rejected', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.product.edit'))
        ->put(route('platform.product.update'), [
            'product_name' => 'Demo SaaS',
            'identification' => 'hostname',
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
        ->assertRedirect(route('platform.settings', ['tab' => 'general']))
        ->assertSessionHasErrors([
            'identification' => 'Choose a supported workspace routing mode.',
        ]);
});

test('blank stripe secrets keep the saved values', function () {
    $admin = User::factory()->platformAdmin()->create();

    ProductSetting::factory()->create([
        'stripe_key' => 'pk_test_saved',
        'stripe_secret' => 'sk_test_saved',
        'stripe_webhook_secret' => 'whsec_saved',
    ]);

    $this
        ->actingAs($admin)
        ->put(route('platform.product.update'), [
            'product_name' => 'Demo SaaS',
            'identification' => TenantIdentification::Path->value,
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
            'stripe_key' => '',
            'stripe_secret' => '',
            'stripe_webhook_secret' => '',
            'sms_driver' => 'log',
            'cashier_currency' => 'usd',
            'demo_enabled' => '0',
        ])
        ->assertRedirect(route('platform.settings', ['tab' => 'general']));

    $settings = ProductSetting::query()->first();

    expect($settings?->stripe_key)->toBe('pk_test_saved')
        ->and($settings?->stripe_secret)->toBe('sk_test_saved')
        ->and($settings?->stripe_webhook_secret)->toBe('whsec_saved');
});

test('saved product settings are applied to runtime config', function () {
    ProductSetting::factory()->withOptionalModules()->create([
        'product_name' => 'Applied SaaS',
        'identification' => TenantIdentification::Subdomain,
        'support_address' => 'help@example.com',
        'demo_enabled' => true,
        'stripe_key' => 'pk_test_live',
        'google_client_id' => 'google-client',
        'google_client_secret' => 'google-secret',
        'google_redirect_uri' => 'http://laravel-saas-starter.test/auth/google/callback',
    ]);

    app(ApplyProductSettings::class)->apply();

    expect(config('product.name'))->toBe('Applied SaaS')
        ->and(config('product.identification'))->toBe('subdomain')
        ->and(config('product.modules.support'))->toBeTrue()
        ->and(config('product.modules.socialite'))->toBeTrue()
        ->and(config('product.support.address'))->toBe('help@example.com')
        ->and(config('demo.enabled'))->toBeTrue()
        ->and(config('cashier.key'))->toBe('pk_test_live')
        ->and(config('services.google.client_id'))->toBe('google-client')
        ->and(config('broadcasting.default'))->toBe('reverb');
});

test('enabling support through product settings opens the support page', function () {
    $admin = User::factory()->platformAdmin()->create();
    $team = $admin->currentTeam;

    $this
        ->actingAs($admin)
        ->get(route('support.index', $team))
        ->assertNotFound();

    $this
        ->actingAs($admin)
        ->put(route('platform.product.update'), [
            'product_name' => 'Demo SaaS',
            'identification' => TenantIdentification::Path->value,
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
                'support' => '1',
                'realtime' => '0',
            ],
            'sms_driver' => 'log',
            'cashier_currency' => 'usd',
            'demo_enabled' => '0',
        ])
        ->assertRedirect(route('platform.settings', ['tab' => 'general']));

    $this
        ->actingAs($admin)
        ->get(route('support.index', $team))
        ->assertOk();
});
