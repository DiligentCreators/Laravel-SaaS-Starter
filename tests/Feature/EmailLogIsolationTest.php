<?php

use App\Enums\EmailLogOrigin;
use App\Enums\TeamRole;
use App\Mail\EmailLogOriginResolver;
use App\Mail\TestMail;
use App\Models\EmailLog;
use App\Models\Team;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

test('sync central mail is stamped as central', function () {
    Mail::to('ops@example.com')->send(new TestMail);

    $log = EmailLog::query()->first();

    expect($log)->not->toBeNull()
        ->and($log->origin)->toBe(EmailLogOrigin::Central)
        ->and($log->team_id)->toBeNull();
});

test('sync tenant mail is stamped with the current tenant', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    $this->actingAs($owner);

    app(TenantContext::class)->set($team);

    Mail::to('member@example.com')->send(new TestMail);

    $log = EmailLog::query()->first();

    expect($log)->not->toBeNull()
        ->and($log->origin)->toBe(EmailLogOrigin::Tenant)
        ->and($log->team_id)->toBe($team->id);
});

test('queued central mail is stamped as central', function () {
    Mail::to('ops@example.com')->queue(new TestMail);

    $log = EmailLog::query()->first();

    expect($log)->not->toBeNull()
        ->and($log->origin)->toBe(EmailLogOrigin::Central)
        ->and($log->team_id)->toBeNull();
});

test('queued tenant mail restores tenant context before stamping', function () {
    $team = Team::factory()->create();

    app(TenantContext::class)->set($team);

    Mail::to('member@example.com')->queue(new TestMail);

    $log = EmailLog::query()->first();

    expect($log)->not->toBeNull()
        ->and($log->origin)->toBe(EmailLogOrigin::Tenant)
        ->and($log->team_id)->toBe($team->id);
});

test('tenant invitation mail is stamped for that tenant and hidden from central logs', function () {
    $admin = User::factory()->platformAdmin()->create();
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->post(route('teams.invitations.store', $team), [
            'email' => 'invited@example.com',
            'role' => TeamRole::Member->value,
        ])
        ->assertRedirect();

    $log = EmailLog::query()->latest('id')->first();

    expect($log)->not->toBeNull()
        ->and($log->origin)->toBe(EmailLogOrigin::Tenant)
        ->and($log->team_id)->toBe($team->id);

    $this
        ->actingAs($admin)
        ->get(route('platform.email-logs.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 0));

    $this
        ->actingAs($admin)
        ->get(route('platform.email-logs.show', $log))
        ->assertNotFound();
});

test('platform test mail is stamped as central', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->post(route('platform.mail.test'), [
            'recipient' => 'ops@example.com',
        ])
        ->assertRedirect(route('platform.mail.edit'));

    $log = EmailLog::query()->latest('id')->first();

    expect($log)->not->toBeNull()
        ->and($log->origin)->toBe(EmailLogOrigin::Central)
        ->and($log->team_id)->toBeNull();
});

test('central email logs hide tenant mail even when search matches', function () {
    $admin = User::factory()->platformAdmin()->create();
    $team = Team::factory()->create();

    EmailLog::factory()->central()->create([
        'subject' => 'Central welcome',
        'to' => [
            ['address' => 'central@example.com', 'name' => null],
        ],
    ]);

    EmailLog::factory()->tenant($team)->create([
        'subject' => 'Tenant welcome',
        'to' => [
            ['address' => 'tenant@example.com', 'name' => null],
        ],
    ]);

    $this
        ->actingAs($admin)
        ->get(route('platform.email-logs.index', [
            'search' => 'welcome',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.subject', 'Central welcome'));
});

test('tenant email log search cannot escape the current tenant', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    EmailLog::factory()->tenant($team)->create([
        'subject' => 'Shared welcome',
        'to' => [
            ['address' => 'northwind@example.com', 'name' => null],
        ],
    ]);
    EmailLog::factory()->tenant($otherTeam)->create([
        'subject' => 'Shared welcome',
        'to' => [
            ['address' => 'contoso@example.com', 'name' => null],
        ],
    ]);
    EmailLog::factory()->central()->create([
        'subject' => 'Shared welcome',
        'to' => [
            ['address' => 'central@example.com', 'name' => null],
        ],
    ]);

    $this
        ->actingAs($owner)
        ->get(route('email-logs.index', [
            $team,
            'search' => 'welcome',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.subject', 'Shared welcome')
            ->where('logs.data.0.to', 'northwind@example.com'));
});

test('tenant owners can view only their tenant email logs', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $tenantLog = EmailLog::factory()->tenant($team)->create([
        'subject' => 'Tenant invitation',
    ]);
    $otherLog = EmailLog::factory()->tenant($otherTeam)->create([
        'subject' => 'Other tenant mail',
    ]);
    $centralLog = EmailLog::factory()->central()->create([
        'subject' => 'Central mail',
    ]);

    $this
        ->actingAs($owner)
        ->get(route('email-logs.index', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('email-logs/index')
            ->has('logs.data', 1)
            ->where('logs.data.0.subject', 'Tenant invitation')
            ->missing('logs.data.0.htmlBody'));

    $this
        ->actingAs($owner)
        ->get(route('email-logs.show', [$team, $tenantLog]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('email-logs/show')
            ->where('log.subject', 'Tenant invitation'));

    $this
        ->actingAs($owner)
        ->get(route('email-logs.show', [$team, $otherLog]))
        ->assertNotFound();

    $this
        ->actingAs($owner)
        ->get(route('email-logs.show', [$team, $centralLog]))
        ->assertNotFound();
});

test('tenant admins can view tenant email logs', function () {
    $admin = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($admin, ['role' => TeamRole::Admin->value]);
    $admin->switchTeam($team);

    EmailLog::factory()->tenant($team)->create();

    $this
        ->actingAs($admin)
        ->get(route('email-logs.index', $team))
        ->assertOk();
});

test('tenant members cannot view tenant email logs', function () {
    $member = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $member->switchTeam($team);
    $log = EmailLog::factory()->tenant($team)->create();

    $this
        ->actingAs($member)
        ->get(route('email-logs.index', $team))
        ->assertForbidden();

    $this
        ->actingAs($member)
        ->get(route('email-logs.show', [$team, $log]))
        ->assertForbidden();
});

test('a tenant user cannot open another tenant email log route', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);
    $otherLog = EmailLog::factory()->tenant($otherTeam)->create();

    $this
        ->actingAs($owner)
        ->get(route('email-logs.index', $otherTeam))
        ->assertForbidden();

    $this
        ->actingAs($owner)
        ->get(route('email-logs.show', [$otherTeam, $otherLog]))
        ->assertForbidden();
});

test('guests are redirected to login from tenant email logs', function () {
    $team = Team::factory()->create();

    $this
        ->get(route('email-logs.index', $team))
        ->assertRedirect(route('login'));
});

test('unresolved tenant isolation does not guess a central stamp', function () {
    $team = Team::factory()->create();
    $request = request();
    $route = new Route(['GET'], '{current_team}/dashboard', fn () => null);
    $route->bind($request);
    $route->setParameter('current_team', $team->slug);
    $request->setRouteResolver(fn () => $route);

    app(TenantContext::class)->requireIsolation();

    $resolved = app(EmailLogOriginResolver::class)->resolve();

    expect($resolved)->toBeNull();
});
