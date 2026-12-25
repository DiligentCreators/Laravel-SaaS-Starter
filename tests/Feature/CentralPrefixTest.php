<?php

use App\Models\ProductSetting;
use App\Models\Team;
use App\Models\User;
use App\Product\ApplyProductSettings;
use Inertia\Testing\AssertableInertia as Assert;

function centralProductPayload(array $overrides = []): array
{
    return [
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
        ...$overrides,
    ];
}

test('platform admins can change the central url prefix with confirmation', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();

    $this
        ->actingAs($admin)
        ->put(route('platform.product.update'), centralProductPayload([
            'central_prefix' => 'backoffice',
            'confirm_prefix' => 'backoffice',
        ]))
        ->assertRedirect();

    $settings = ProductSetting::query()->first();

    expect($settings?->central_prefix)->toBe('backoffice')
        ->and($settings?->previous_central_prefixes)->toContain('platform');

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $admin->id,
        'action' => 'platform.central.prefix.updated',
    ]);

    app(ApplyProductSettings::class)->apply();

    $this
        ->actingAs($admin)
        ->get('/backoffice')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/overview')
            ->where('central.prefix', 'backoffice'));
});

test('changing the central prefix without confirmation is rejected', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.product.edit'))
        ->put(route('platform.product.update'), centralProductPayload([
            'central_prefix' => 'backoffice',
        ]))
        ->assertRedirect(route('platform.settings', ['tab' => 'general']))
        ->assertSessionHasErrors([
            'confirm_prefix' => 'Type the new Central URL prefix to confirm this change.',
        ]);

    expect(ProductSetting::query()->first()?->central_prefix)->toBe('platform');
});

test('invalid central prefixes are rejected', function (string $prefix, string $message) {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.product.edit'))
        ->put(route('platform.product.update'), centralProductPayload([
            'central_prefix' => $prefix,
            'confirm_prefix' => $prefix,
        ]))
        ->assertRedirect(route('platform.settings', ['tab' => 'general']))
        ->assertSessionHasErrors(['central_prefix' => $message]);
})->with([
    'too short' => ['ab', 'The Central URL prefix must be between 3 and 32 characters.'],
    'uppercase is normalized then still reserved' => ['API', 'This prefix is reserved.'],
    'leading hyphen' => ['-admin', 'Use lowercase letters, numbers, and hyphens only.'],
    'trailing hyphen' => ['admin-', 'Use lowercase letters, numbers, and hyphens only.'],
    'reserved login' => ['login', 'This prefix is reserved.'],
]);

test('the reserved t prefix is rejected', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.product.edit'))
        ->put(route('platform.product.update'), centralProductPayload([
            'central_prefix' => 't',
            'confirm_prefix' => 't',
        ]))
        ->assertRedirect(route('platform.settings', ['tab' => 'general']))
        ->assertSessionHasErrors('central_prefix');
});

test('a prefix that collides with a tenant slug is rejected', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();
    Team::factory()->create(['slug' => 'northwind']);

    $this
        ->actingAs($admin)
        ->from(route('platform.product.edit'))
        ->put(route('platform.product.update'), centralProductPayload([
            'central_prefix' => 'northwind',
            'confirm_prefix' => 'northwind',
        ]))
        ->assertRedirect(route('platform.settings', ['tab' => 'general']))
        ->assertSessionHasErrors([
            'central_prefix' => 'A workspace already uses this slug.',
        ]);
});

test('a prefix that collides with a soft deleted tenant slug is rejected', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();
    $team = Team::factory()->create(['slug' => 'retired']);
    $team->delete();

    $this
        ->actingAs($admin)
        ->from(route('platform.product.edit'))
        ->put(route('platform.product.update'), centralProductPayload([
            'central_prefix' => 'retired',
            'confirm_prefix' => 'retired',
        ]))
        ->assertRedirect(route('platform.settings', ['tab' => 'general']))
        ->assertSessionHasErrors('central_prefix');
});

test('admin prefix is rejected when a tenant already uses admin', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();
    $team = Team::factory()->create();
    $team->forceFill(['slug' => 'admin'])->saveQuietly();

    $this
        ->actingAs($admin)
        ->from(route('platform.product.edit'))
        ->put(route('platform.product.update'), centralProductPayload([
            'central_prefix' => 'admin',
            'confirm_prefix' => 'admin',
        ]))
        ->assertRedirect(route('platform.settings', ['tab' => 'general']))
        ->assertSessionHasErrors([
            'central_prefix' => 'This prefix is reserved.',
        ]);
});

test('previous central prefix urls redirect to the current prefix', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create([
        'central_prefix' => 'backoffice',
        'previous_central_prefixes' => ['platform'],
    ]);
    app(ApplyProductSettings::class)->apply();

    $this
        ->actingAs($admin)
        ->get('/platform/tenants')
        ->assertRedirect('/backoffice/tenants')
        ->assertStatus(302);
});

test('guests and tenant users receive a 404 for previous central prefix urls', function () {
    ProductSetting::factory()->create([
        'central_prefix' => 'backoffice',
        'previous_central_prefixes' => ['platform'],
    ]);
    app(ApplyProductSettings::class)->apply();

    $this
        ->get('/platform/tenants')
        ->assertNotFound();

    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get('/platform/tenants')
        ->assertNotFound();
});

test('regular users receive a 404 for central urls', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('platform.overview'))
        ->assertNotFound();
});
