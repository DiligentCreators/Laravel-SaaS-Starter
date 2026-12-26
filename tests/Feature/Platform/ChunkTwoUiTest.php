<?php

use App\Enums\TeamRole;
use App\Enums\TenantStatus;
use App\Models\AuditLog;
use App\Models\EmailLog;
use App\Models\ProductSetting;
use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('central overview and settings expose lightweight health kpis without billing analytics on the general tab', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create();
    Team::factory()->create(['status' => TenantStatus::Active]);
    Team::factory()->create(['status' => TenantStatus::Suspended]);
    EmailLog::factory()->central()->create();
    AuditLog::query()->create([
        'team_id' => null,
        'user_id' => $admin->id,
        'action' => 'platform.theme.updated',
    ]);

    $this
        ->actingAs($admin)
        ->get(route('platform.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/overview')
            ->has('stats.tenants')
            ->has('stats.activeTenants')
            ->has('stats.suspendedTenants')
            ->has('stats.enabledModules')
            ->has('stats.installedModules')
            ->has('stats.disabledModules')
            ->has('stats.mailHealth')
            ->has('stats.mailSent')
            ->has('stats.mailFailed')
            ->has('stats.events24h')
            ->has('stats.lastEventAt')
            ->has('recentActivity.0.actionLabel')
            ->has('billing.subscriptions')
            ->has('billing.invoices')
            ->has('billing.topPlans')
            ->has('billing.topModules'));

    $this
        ->actingAs($admin)
        ->get(route('platform.settings', ['tab' => 'general']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/settings/index')
            ->has('kpis.tenants')
            ->has('kpis.enabledModules')
            ->has('kpis.mailHealth')
            ->has('kpis.events24h')
            ->where('billing.analytics', null));
});

test('the workspace dashboard hides member and email counts the user cannot view', function () {
    $owner = User::factory()->create(['name' => 'Amina Khan']);
    $member = User::factory()->create(['name' => 'Bilal Ahmed']);
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $owner->switchTeam($team);
    $member->switchTeam($team);

    $this
        ->actingAs($owner)
        ->get(route('dashboard', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('firstName', 'Amina')
            ->where('canInvite', true)
            ->where('stats.members', 2)
            ->where('stats.pendingInvitations', 0)
            ->has('stats.enabledModules')
            ->has('stats.emailsSent')
            ->has('teamMembers')
            ->has('enabledModules'));

    $this
        ->actingAs($member)
        ->get(route('dashboard', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('firstName', 'Bilal')
            ->where('canInvite', false)
            ->where('stats.members', 2)
            ->where('stats.pendingInvitations', 0)
            ->where('stats.emailsSent', null)
            ->has('teamMembers'));
});

test('the workspace directory can search and filter without dropping owner and url details', function () {
    $admin = User::factory()->platformAdmin()->create();
    $owner = User::factory()->withoutTeam()->create(['email' => 'northwind.owner@example.com']);
    $active = Team::factory()->create(['name' => 'Northwind Traders']);
    $suspended = Team::factory()->suspended()->create(['name' => 'Fabrikam']);
    $active->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    $this
        ->actingAs($admin)
        ->get(route('platform.tenants.index', [
            'q' => 'Northwind',
            'status' => TenantStatus::Active->value,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/tenants/index')
            ->has('tenants.data', 1)
            ->where('tenants.data.0.name', 'Northwind Traders')
            ->where('tenants.data.0.ownerEmail', 'northwind.owner@example.com')
            ->has('tenants.data.0.url')
            ->has('tenants.data.0.modules')
            ->where('filters.q', 'Northwind')
            ->where('filters.status', TenantStatus::Active->value)
            ->has('statuses'));

    $this
        ->actingAs($admin)
        ->get(route('platform.tenants.index', [
            'status' => TenantStatus::Suspended->value,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tenants.data', 1)
            ->where('tenants.data.0.name', 'Fabrikam')
            ->where('tenants.data.0.status', TenantStatus::Suspended->value)
            ->where('tenants.data.0.statusLabel', 'Suspended'));

    $this
        ->actingAs($admin)
        ->get(route('platform.tenants.index', ['status' => 'not-a-status']))
        ->assertSessionHasErrors('status');

    expect($suspended->status)->toBe(TenantStatus::Suspended);
});

test('email and audit lists include human labels while keeping raw action keys and workspace names', function () {
    $admin = User::factory()->platformAdmin()->create();
    $owner = User::factory()->create();
    $team = Team::factory()->create(['name' => 'Contoso']);
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    EmailLog::factory()->tenant($team)->create([
        'subject' => 'Workspace invitation',
    ]);
    AuditLog::query()->create([
        'team_id' => $team->id,
        'user_id' => $owner->id,
        'action' => 'invitation.created',
    ]);
    AuditLog::query()->create([
        'team_id' => null,
        'user_id' => $admin->id,
        'action' => 'platform.theme.updated',
    ]);

    $this
        ->actingAs($owner)
        ->get(route('email-logs.index', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('email-logs/index')
            ->where('teamName', 'Contoso')
            ->has('logs.data.0.sentAt')
            ->where('logs.data.0.subject', 'Workspace invitation'));

    $this
        ->actingAs($owner)
        ->get(route('audit.index', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('audit/index')
            ->where('logs.0.action', 'invitation.created')
            ->where('logs.0.actionLabel', 'Invited a member')
            ->where('logs.0.target', 'Contoso'));

    $this
        ->actingAs($admin)
        ->get(route('platform.email-logs.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/email-logs/index')
            ->has('logs.data'));

    $this
        ->actingAs($admin)
        ->get(route('platform.audit-logs.index', [
            'action' => 'platform.theme.updated',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('logs.data.0.action', 'platform.theme.updated')
            ->where('logs.data.0.actionLabel', 'Updated the global theme')
            ->where('logs.data.0.target', 'Central'));
});

test('workspace appearance settings list the users other workspaces and keep inherit fallback fields', function () {
    [$owner, $team] = [
        User::factory()->withoutTeam()->create(),
        Team::factory()->create(['name' => 'Primary Workspace']),
    ];
    $other = Team::factory()->create(['name' => 'Second Workspace']);
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $other->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->get(route('team-settings.edit', ['current_team' => $team, 'tab' => 'appearance']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant-settings/edit')
            ->where('tab', 'appearance')
            ->has('theme.allowOverride')
            ->has('theme.central.light.primary')
            ->has('presets.0.label')
            ->where('presets.0.label', 'Diligent Red')
            ->has('otherWorkspaces', 1)
            ->where('otherWorkspaces.0.name', 'Second Workspace')
            ->where('otherWorkspaces.0.themeSource', 'inherit'));
});
