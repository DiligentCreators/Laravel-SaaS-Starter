<?php

use App\Enums\TeamRole;
use App\Models\ProductSetting;
use App\Models\Team;
use App\Models\User;
use App\Product\ApplyProductSettings;
use App\Routing\TenantUrl;

test('path mode resolves tenant dashboard urls', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['slug' => 'acme']);
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->get('/'.$team->slug.'/dashboard')
        ->assertOk();

    expect(app(TenantUrl::class)->dashboard($team))->toContain('/'.$team->slug.'/dashboard');
});

test('prefixed path mode serves t slug urls and redirects legacy path urls', function () {
    ProductSetting::factory()->create(['identification' => 'path_prefixed']);
    app(ApplyProductSettings::class)->apply();

    $owner = User::factory()->create();
    $team = Team::factory()->create(['slug' => 'acme']);
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->get('/t/'.$team->slug.'/dashboard')
        ->assertOk();

    $this
        ->actingAs($owner)
        ->get('/'.$team->slug.'/dashboard')
        ->assertRedirect('/t/'.$team->slug.'/dashboard');

    expect(app(TenantUrl::class)->dashboard($team))->toContain('/t/'.$team->slug.'/dashboard');
});

test('switching workspaces redirects to the canonical dashboard for prefixed path mode', function () {
    ProductSetting::factory()->create(['identification' => 'path_prefixed']);
    app(ApplyProductSettings::class)->apply();

    $user = User::factory()->create();
    $team = Team::factory()->create(['slug' => 'northwind']);
    $team->members()->attach($user, ['role' => TeamRole::Member->value]);

    $this
        ->actingAs($user)
        ->post(route('teams.switch', $team))
        ->assertRedirect('/t/'.$team->slug.'/dashboard');

    expect($user->fresh()->current_team_id)->toBe($team->id);
});

test('anonymous legacy tenant urls do not redirect to the canonical workspace url', function () {
    ProductSetting::factory()->create(['identification' => 'path_prefixed']);
    app(ApplyProductSettings::class)->apply();

    $team = Team::factory()->create(['slug' => 'acme']);

    $this
        ->get('/'.$team->slug.'/dashboard')
        ->assertRedirect(route('login'));
});

test('subdomain mode resolves the tenant from the host without the domains module', function () {
    ProductSetting::factory()->create([
        'identification' => 'subdomain',
        'central_domain' => 'saas.test',
        'modules' => [
            'billing' => true,
            'branches' => true,
            'files' => true,
            'notifications' => true,
            'audit' => true,
            'api' => true,
            'platform' => true,
            'domains' => false,
            'socialite' => false,
            'sms' => false,
            'support' => false,
            'realtime' => false,
        ],
    ]);
    app(ApplyProductSettings::class)->apply();

    $owner = User::factory()->create();
    $team = Team::factory()->create(['slug' => 'acme']);
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->get('http://acme.saas.test/dashboard')
        ->assertOk();

    expect(app(TenantUrl::class)->dashboard($team))->toBe('http://acme.saas.test/dashboard');
});

test('subdomain mode redirects central host path urls to the tenant host', function () {
    ProductSetting::factory()->create([
        'identification' => 'subdomain',
        'central_domain' => 'saas.test',
    ]);
    app(ApplyProductSettings::class)->apply();
    config(['app.url' => 'http://saas.test']);

    $owner = User::factory()->create();
    $team = Team::factory()->create(['slug' => 'acme']);
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->get('http://saas.test/'.$team->slug.'/dashboard')
        ->assertRedirect('http://acme.saas.test/dashboard');
});

test('a user cannot open another tenant through a mismatched host', function () {
    ProductSetting::factory()->create([
        'identification' => 'subdomain',
        'central_domain' => 'saas.test',
    ]);
    app(ApplyProductSettings::class)->apply();

    $owner = User::factory()->create();
    $team = Team::factory()->create(['slug' => 'acme']);
    $other = Team::factory()->create(['slug' => 'other']);
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $other->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->get('http://other.saas.test/'.$team->slug.'/dashboard')
        ->assertNotFound();
});
