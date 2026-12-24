<?php

use App\Enums\TeamRole;
use App\Models\AuditLog;
use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('platform admins can view central and impersonation audit events', function () {
    $admin = User::factory()->platformAdmin()->create();
    $owner = User::factory()->create();
    $team = Team::factory()->create(['name' => 'Northwind']);

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    AuditLog::query()->create([
        'team_id' => null,
        'user_id' => $admin->id,
        'action' => 'platform.mail.updated',
        'properties' => [
            'mailer' => 'smtp',
            'smtp_password' => 'should-not-leak',
        ],
    ]);

    $this
        ->actingAs($admin)
        ->post(route('platform.tenants.store'), [
            'name' => 'Created Tenant',
            'owner_mode' => 'existing',
            'owner_email' => $owner->email,
            'send_welcome' => '0',
        ]);

    $this
        ->actingAs($admin)
        ->post(route('platform.impersonation.store', [$team, $owner]));

    $this
        ->actingAs($admin)
        ->get(route('platform.audit-logs.index', [
            'search' => 'impersonation',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/audit-logs/index')
            ->has('logs.data')
            ->where('logs.data.0.action', 'platform.impersonation.started')
            ->where('logs.data.0.isImpersonation', true));
});

test('the central audit viewer can list tenant create events and central events', function () {
    $admin = User::factory()->platformAdmin()->create();

    AuditLog::query()->create([
        'team_id' => null,
        'user_id' => $admin->id,
        'action' => 'platform.product.updated',
        'properties' => ['product_name' => 'Example'],
    ]);

    AuditLog::query()->create([
        'team_id' => null,
        'user_id' => $admin->id,
        'action' => 'platform.tenant.created',
        'properties' => ['owner_email' => 'owner@example.com'],
    ]);

    $this
        ->actingAs($admin)
        ->get(route('platform.audit-logs.index', [
            'tenant' => 'central',
            'action' => 'platform.product.updated',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/audit-logs/index')
            ->has('logs.data', 1)
            ->where('logs.data.0.action', 'platform.product.updated')
            ->missing('logs.data.0.properties.smtp_password'));
});

test('the central audit viewer does not expose secret properties', function () {
    $admin = User::factory()->platformAdmin()->create();

    AuditLog::query()->create([
        'team_id' => null,
        'user_id' => $admin->id,
        'action' => 'platform.mail.updated',
        'properties' => [
            'mailer' => 'smtp',
            'smtp_password' => 'should-not-leak',
        ],
    ]);

    $this
        ->actingAs($admin)
        ->get(route('platform.audit-logs.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('logs.data.0.properties.mailer', 'smtp')
            ->missing('logs.data.0.properties.smtp_password'));
});

test('tenant users cannot view the central audit viewer', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('platform.audit-logs.index'))
        ->assertForbidden();
});

test('guests are redirected to login from the central audit viewer', function () {
    $this
        ->get(route('platform.audit-logs.index'))
        ->assertRedirect(route('login'));
});
