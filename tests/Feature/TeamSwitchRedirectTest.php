<?php

use App\Enums\TeamRole;
use App\Models\ProductSetting;
use App\Models\Team;
use App\Models\TenantDomain;
use App\Models\User;
use App\Product\ApplyProductSettings;
use App\Routing\TenantUrl;
use Inertia\Inertia;

test('switching workspaces redirects to the target canonical dashboard in path mode', function () {
    $user = User::factory()->create();
    $from = $user->currentTeam;
    $team = Team::factory()->create(['slug' => 'northwind']);
    $team->members()->attach($user, ['role' => TeamRole::Member->value]);
    $user->switchTeam($from);

    $this
        ->actingAs($user)
        ->post(route('teams.switch', $team))
        ->assertRedirect(app(TenantUrl::class)->dashboard($team));

    expect($user->fresh()->current_team_id)->toBe($team->id);
});

test('an inertia workspace switch redirects to the target dashboard in path mode', function () {
    $user = User::factory()->create();
    $from = $user->currentTeam;
    $team = Team::factory()->create(['slug' => 'northwind']);
    $team->members()->attach($user, ['role' => TeamRole::Member->value]);
    $user->switchTeam($from);

    $target = app(TenantUrl::class)->dashboard($team);

    $response = $this
        ->actingAs($user)
        ->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) Inertia::getVersion(),
        ])
        ->post(route('teams.switch', $team));

    $response
        ->assertRedirect($target)
        ->assertHeaderMissing('X-Inertia-Location');

    expect($response->status())->toBeIn([302, 303])
        ->and($user->fresh()->current_team_id)->toBe($team->id);
});

test('switching workspaces redirects to the prefixed canonical dashboard', function () {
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

test('an inertia workspace switch redirects to the prefixed dashboard', function () {
    ProductSetting::factory()->create(['identification' => 'path_prefixed']);
    app(ApplyProductSettings::class)->apply();

    $user = User::factory()->create();
    $team = Team::factory()->create(['slug' => 'northwind']);
    $team->members()->attach($user, ['role' => TeamRole::Member->value]);

    $target = app(TenantUrl::class)->dashboard($team);

    $response = $this
        ->actingAs($user)
        ->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) Inertia::getVersion(),
        ])
        ->post(route('teams.switch', $team));

    $response
        ->assertRedirect($target)
        ->assertHeaderMissing('X-Inertia-Location');

    expect($response->status())->toBeIn([302, 303])
        ->and($user->fresh()->current_team_id)->toBe($team->id)
        ->and($target)->toContain('/t/'.$team->slug.'/dashboard');
});

test('an inertia workspace switch uses a location visit for subdomain dashboards', function () {
    ProductSetting::factory()->create([
        'identification' => 'subdomain',
        'central_domain' => 'saas.test',
    ]);
    app(ApplyProductSettings::class)->apply();
    config(['app.url' => 'http://saas.test']);

    $user = User::factory()->create();
    $team = Team::factory()->create(['slug' => 'northwind']);
    $team->members()->attach($user, ['role' => TeamRole::Member->value]);

    $target = app(TenantUrl::class)->dashboard($team);

    $this
        ->actingAs($user)
        ->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) Inertia::getVersion(),
        ])
        ->post('http://saas.test/settings/teams/'.$team->slug.'/switch')
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', $target);

    expect($user->fresh()->current_team_id)->toBe($team->id)
        ->and($target)->toBe('http://northwind.saas.test/dashboard');
});

test('an inertia workspace switch uses a location visit for custom domain dashboards', function () {
    ProductSetting::factory()->withOptionalModules()->create([
        'identification' => 'custom',
        'central_domain' => 'saas.test',
    ]);
    app(ApplyProductSettings::class)->apply();
    config(['app.url' => 'http://saas.test']);

    $user = User::factory()->create();
    $team = Team::factory()->create(['slug' => 'northwind']);
    $team->members()->attach($user, ['role' => TeamRole::Member->value]);

    TenantDomain::factory()->verified()->create([
        'team_id' => $team->id,
        'hostname' => 'app.customer.test',
    ]);

    $target = app(TenantUrl::class)->dashboard($team);

    $this
        ->actingAs($user)
        ->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) Inertia::getVersion(),
        ])
        ->post('http://saas.test/settings/teams/'.$team->slug.'/switch')
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', $target);

    expect($user->fresh()->current_team_id)->toBe($team->id)
        ->and($target)->toBe('http://app.customer.test/dashboard');
});
