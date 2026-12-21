<?php

use App\Enums\TeamRole;
use App\Enums\TenantStatus;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

test('seeding does not create demo records when demo data is disabled', function () {
    config(['demo.enabled' => false]);

    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('is_demo', true)->count())->toBe(0);
    expect(Team::query()->where('is_demo', true)->count())->toBe(0);
});

test('seeding creates central users and five typed demo tenants when demo data is enabled', function () {
    config([
        'demo.enabled' => true,
        'demo.password' => 'password',
    ]);

    $this->seed(DatabaseSeeder::class);

    $platformAdmin = User::query()->where('email', 'demo.platform@example.com')->first();
    $centralOwner = User::query()->where('email', 'demo.owner@example.com')->first();
    $centralAdmin = User::query()->where('email', 'demo.admin@example.com')->first();
    $centralMember = User::query()->where('email', 'demo.member@example.com')->first();
    $centralTeam = Team::query()->where('slug', 'demo-central')->first();

    expect($platformAdmin)->not->toBeNull()
        ->and($platformAdmin->is_demo)->toBeTrue()
        ->and($platformAdmin->isPlatformAdmin())->toBeTrue();
    expect($centralOwner)->not->toBeNull();
    expect($centralAdmin)->not->toBeNull();
    expect($centralMember)->not->toBeNull();
    expect($centralTeam)->not->toBeNull()
        ->and($centralTeam->is_demo)->toBeTrue()
        ->and($centralTeam->status)->toBe(TenantStatus::Active)
        ->and($centralOwner->teamRole($centralTeam))->toBe(TeamRole::Owner)
        ->and($centralAdmin->teamRole($centralTeam))->toBe(TeamRole::Admin)
        ->and($centralMember->teamRole($centralTeam))->toBe(TeamRole::Member);

    expect(Team::query()->where('is_demo', true)->where('is_personal', false)->count())->toBe(6);
    expect(User::query()->where('is_demo', true)->count())->toBe(19);

    $northwind = Team::query()->where('slug', 'demo-northwind')->first();
    $contoso = Team::query()->where('slug', 'demo-contoso')->first();
    $fabrikam = Team::query()->where('slug', 'demo-fabrikam')->first();
    $adventure = Team::query()->where('slug', 'demo-adventure')->first();
    $tailspin = Team::query()->where('slug', 'demo-tailspin')->first();

    expect($northwind?->status)->toBe(TenantStatus::Active)
        ->and($northwind?->plan?->slug)->toBe('free');
    expect($contoso?->status)->toBe(TenantStatus::Active)
        ->and($contoso?->plan?->slug)->toBe('pro');
    expect($fabrikam?->status)->toBe(TenantStatus::Suspended);
    expect($adventure?->status)->toBe(TenantStatus::Deactivated)
        ->and($adventure?->plan?->slug)->toBe('pro');
    expect($tailspin?->status)->toBe(TenantStatus::Archived);

    $northwindOwner = User::query()->where('email', 'demo-northwind.owner@example.com')->first();
    $northwindAdmin = User::query()->where('email', 'demo-northwind.admin@example.com')->first();
    $northwindMember = User::query()->where('email', 'demo-northwind.member@example.com')->first();

    expect($northwindOwner?->teamRole($northwind))->toBe(TeamRole::Owner);
    expect($northwindAdmin?->teamRole($northwind))->toBe(TeamRole::Admin);
    expect($northwindMember?->teamRole($northwind))->toBe(TeamRole::Member);
    expect(Hash::check('password', $northwindOwner->password))->toBeTrue();
});

test('disabling demo data removes demo records and keeps other users', function () {
    $user = User::factory()->create();

    config([
        'demo.enabled' => true,
        'demo.password' => 'password',
    ]);
    $this->seed(DatabaseSeeder::class);

    config(['demo.enabled' => false]);
    $this->seed(DatabaseSeeder::class);

    $this->assertModelExists($user);
    expect(User::query()->where('is_demo', true)->count())->toBe(0);
    expect(Team::withTrashed()->where('is_demo', true)->count())->toBe(0);
});

test('reseeding demo data does not duplicate users or tenants', function () {
    config([
        'demo.enabled' => true,
        'demo.password' => 'password',
    ]);

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('is_demo', true)->count())->toBe(19);
    expect(Team::query()->where('slug', 'demo-central')->count())->toBe(1);
    expect(Team::query()->where('slug', 'demo-northwind')->count())->toBe(1);
});

test('the demo sync command seeds and later removes demo records from the flag', function () {
    config([
        'demo.enabled' => true,
        'demo.password' => 'password',
    ]);

    $this->artisan('demo:sync')->assertSuccessful();

    $this->assertDatabaseHas('users', [
        'email' => 'demo.owner@example.com',
        'is_demo' => true,
    ]);

    config(['demo.enabled' => false]);

    $this->artisan('demo:sync')->assertSuccessful();

    $this->assertDatabaseMissing('users', [
        'email' => 'demo.owner@example.com',
    ]);
});

test('a seeded demo owner can sign in', function () {
    config([
        'demo.enabled' => true,
        'demo.password' => 'password',
    ]);
    $this->seed(DatabaseSeeder::class);

    $response = $this->post(route('login.store'), [
        'email' => 'demo.owner@example.com',
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard'));
});

test('demo seeding refuses an empty password', function () {
    config([
        'demo.enabled' => true,
        'demo.password' => '',
    ]);

    $this->artisan('demo:sync')->assertFailed();

    expect(User::query()->where('is_demo', true)->count())->toBe(0);
});

test('demo seeding refuses to overwrite a non-demo user', function () {
    User::factory()->create([
        'email' => 'demo.owner@example.com',
    ]);

    config([
        'demo.enabled' => true,
        'demo.password' => 'password',
    ]);

    $this->artisan('demo:sync')->assertFailed();

    $user = User::query()->where('email', 'demo.owner@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->is_demo)->toBeFalse();
});
