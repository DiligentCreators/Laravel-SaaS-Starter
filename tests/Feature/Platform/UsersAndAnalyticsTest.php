<?php

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('platform admins can view the central user directory', function () {
    $admin = User::factory()->platformAdmin()->create();
    $member = User::factory()->create([
        'name' => 'Amina Khan',
        'email' => 'amina@example.com',
    ]);

    $this
        ->actingAs($admin)
        ->get(route('platform.users.index', ['q' => 'Amina']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/users/index')
            ->has('users.data')
            ->where('filters.q', 'Amina')
            ->where('users.data.0.email', 'amina@example.com')
            ->missing('users.data.0.password')
            ->missing('users.data.0.two_factor_secret')
            ->missing('users.data.0.remember_token'));

    expect($member->email)->toBe('amina@example.com');
});

test('regular users cannot view the central user directory', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('platform.users.index'))
        ->assertNotFound();
});

test('guests are redirected to login from the central user directory', function () {
    $this
        ->get(route('platform.users.index'))
        ->assertRedirect(route('login'));
});

test('platform admins can view central analytics', function () {
    $admin = User::factory()->platformAdmin()->create();
    $team = Team::factory()->create();
    Invoice::factory()->paid()->create([
        'team_id' => $team->id,
        'total_minor' => 4500,
    ]);
    Invoice::factory()->create([
        'team_id' => $team->id,
        'status' => InvoiceStatus::Open,
        'total_minor' => 2500,
    ]);

    $this
        ->actingAs($admin)
        ->get(route('platform.analytics'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/analytics/index')
            ->where('analytics.invoices.paid', 1)
            ->where('analytics.invoices.revenue_minor', 4500)
            ->has('analytics.subscriptions')
            ->has('analytics.topPlans')
            ->has('analytics.topModules'));
});

test('regular users cannot view central analytics', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('platform.analytics'))
        ->assertNotFound();
});

test('guests are redirected to login from central analytics', function () {
    $this
        ->get(route('platform.analytics'))
        ->assertRedirect(route('login'));
});

test('platform admins see workspace overview details', function () {
    $admin = User::factory()->platformAdmin()->create();
    $owner = User::factory()->create();
    $team = Team::factory()->create(['name' => 'Northwind']);
    $team->members()->attach($owner, ['role' => 'owner']);

    $this
        ->actingAs($admin)
        ->get(route('platform.tenants.show', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/tenants/show')
            ->where('tenant.name', 'Northwind')
            ->where('tenant.owner.email', $owner->email)
            ->has('tenant.url')
            ->has('tenant.membersCount')
            ->has('tenant.enabledModulesCount')
            ->has('activity'));
});
