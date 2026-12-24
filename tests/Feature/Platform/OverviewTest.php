<?php

use App\Enums\TenantStatus;
use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('platform admins can view the overview dashboard', function () {
    $admin = User::factory()->platformAdmin()->create();
    Team::factory()->create(['status' => TenantStatus::Active]);
    Team::factory()->create(['status' => TenantStatus::Suspended]);

    $this
        ->actingAs($admin)
        ->get(route('platform.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/overview')
            ->has('stats.tenants')
            ->has('stats.activeTenants')
            ->has('stats.suspendedTenants')
            ->has('stats.users')
            ->has('stats.enabledModules')
            ->has('recentActivity')
            ->where('stats.suspendedTenants', 1));
});

test('regular users cannot view the overview dashboard', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('platform.overview'))
        ->assertForbidden();
});

test('guests are redirected to login from the overview dashboard', function () {
    $this
        ->get(route('platform.overview'))
        ->assertRedirect(route('login'));
});
