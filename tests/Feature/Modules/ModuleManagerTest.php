<?php

use App\Models\User;
use App\Modules\ModuleManager;
use App\Modules\ModuleRegistry;
use App\Support\Product;
use Laravel\Pennant\Feature;

test('unknown module keys fail closed', function () {
    expect(Product::moduleEnabled('not-a-module'))->toBeFalse()
        ->and(app(ModuleManager::class)->globallyEnabled('not-a-module'))->toBeFalse();
});

test('registry keys match the product module config keys', function () {
    expect(app(ModuleRegistry::class)->keys())
        ->toEqualCanonicalizing(array_keys(config('product.modules')));
});

test('a tenant override disables a globally enabled module for that tenant only', function () {
    $ownerA = User::factory()->create();
    $ownerB = User::factory()->create();
    $teamA = $ownerA->currentTeam;
    $teamB = $ownerB->currentTeam;

    app(ModuleManager::class)->syncTenantOverrides($teamA, [
        'billing' => false,
    ]);

    $this
        ->actingAs($ownerA)
        ->get(route('billing.show', $teamA))
        ->assertNotFound();

    $this
        ->actingAs($ownerB)
        ->get(route('billing.show', $teamB))
        ->assertOk();
});

test('a globally disabled module stays unavailable even if a tenant override is active', function () {
    $user = User::factory()->create();
    $team = $user->currentTeam;

    config(['product.modules.billing' => false]);
    Feature::for($team)->activate('module:billing');

    $this
        ->actingAs($user)
        ->get(route('billing.show', $team))
        ->assertNotFound();
});

test('shared module props follow the current tenant override', function () {
    $user = User::factory()->create();
    $team = $user->currentTeam;

    app(ModuleManager::class)->syncTenantOverrides($team, [
        'billing' => false,
        'support' => false,
    ]);

    $this
        ->actingAs($user)
        ->get(route('dashboard', $team))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('product.modules.billing', false)
            ->where('product.modules.branches', true));
});

test('direct posts to a tenant-disabled module fail', function () {
    $user = User::factory()->create();
    $team = $user->currentTeam;

    app(ModuleManager::class)->syncTenantOverrides($team, [
        'billing' => false,
    ]);

    $this
        ->actingAs($user)
        ->post(route('billing.checkout', $team), [
            'plan' => 'pro',
        ])
        ->assertNotFound();
});

test('a tenant override disables notifications for that tenant only', function () {
    $ownerA = User::factory()->create();
    $ownerB = User::factory()->create();

    app(ModuleManager::class)->syncTenantOverrides($ownerA->currentTeam, [
        'notifications' => false,
    ]);

    $this
        ->actingAs($ownerA)
        ->get(route('notifications.index'))
        ->assertNotFound();

    $this
        ->actingAs($ownerB)
        ->get(route('notifications.index'))
        ->assertOk();
});

test('a tenant override disables the api for that tenant', function () {
    $user = User::factory()->create();
    $token = $user->createToken('CLI', ['user:read'])->plainTextToken;

    app(ModuleManager::class)->syncTenantOverrides($user->currentTeam, [
        'api' => false,
    ]);

    $this
        ->withToken($token)
        ->getJson('/api/v1/user')
        ->assertNotFound();
});
