<?php

use App\Models\ProductSetting;
use App\Models\Team;
use App\Models\User;
use App\Product\ApplyProductSettings;

test('central tenant creation rejects reserved slugs', function (string $slug) {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.tenants.create'))
        ->post(route('platform.tenants.store'), [
            'name' => 'Reserved Tenant',
            'slug' => $slug,
            'owner_mode' => 'existing',
            'owner_email' => $admin->email,
            'send_welcome' => '0',
        ])
        ->assertRedirect(route('platform.tenants.create'))
        ->assertSessionHasErrors('slug');

    expect(Team::query()->where('slug', $slug)->exists())->toBeFalse();
})->with(['platform', 't', 'login', 'settings', 'dashboard']);

test('user team creation rejects reserved team names', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->from(route('teams.index'))
        ->post(route('teams.store'), [
            'name' => 'Login',
        ])
        ->assertRedirect(route('teams.index'))
        ->assertSessionHasErrors('name');
});

test('generated slugs skip reserved words', function () {
    $team = Team::factory()->create([
        'name' => 'Login',
        'slug' => null,
    ]);

    expect($team->slug)->not->toBe('login')
        ->and($team->slug)->not->toBe('platform');
});

test('generated slug suffixes skip the current central prefix', function () {
    ProductSetting::factory()->create([
        'central_prefix' => 'acme-1',
        'previous_central_prefixes' => ['platform'],
    ]);
    app(ApplyProductSettings::class)->apply();

    Team::factory()->create(['name' => 'Acme', 'slug' => 'acme']);

    $team = Team::factory()->create([
        'name' => 'Acme',
        'slug' => null,
    ]);

    expect($team->slug)->not->toBe('acme-1')
        ->and($team->slug)->toBe('acme-2');
});
