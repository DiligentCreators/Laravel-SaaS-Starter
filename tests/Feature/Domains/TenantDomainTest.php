<?php

use App\Domains\Contracts\DnsRecordLookup;
use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\TenantDomain;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config([
        'product.modules.domains' => true,
        'product.identification' => 'custom',
        'product.central_domain' => 'saas.test',
    ]);
});

test('owners can add a custom domain from team settings', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->post(route('domains.store', $team), [
            'hostname' => 'https://App.Example.com/path',
        ])
        ->assertRedirect(route('team-settings.edit', $team));

    $this->assertDatabaseHas('tenant_domains', [
        'team_id' => $team->id,
        'hostname' => 'app.example.com',
        'type' => 'custom',
    ]);
});

test('team settings show domain verification instructions', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $domain = TenantDomain::factory()->create([
        'team_id' => $team->id,
        'hostname' => 'app.example.com',
        'verification_token' => 'verify-token',
    ]);

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->get(route('team-settings.edit', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant-settings/edit')
            ->where('domainsEnabled', true)
            ->where('domains.0.hostname', 'app.example.com')
            ->where('domains.0.verificationHost', '_dc-foundation.app.example.com')
            ->where('domains.0.verificationValue', 'dc-verify=verify-token'));

    expect($domain->fresh()->isVerified())->toBeFalse();
});

test('owners can verify a domain when the dns txt record matches', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $domain = TenantDomain::factory()->create([
        'team_id' => $team->id,
        'hostname' => 'app.example.com',
        'verification_token' => 'verify-token',
    ]);

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this->app->instance(DnsRecordLookup::class, new class implements DnsRecordLookup
    {
        public function txtRecords(string $hostname): array
        {
            return $hostname === '_dc-foundation.app.example.com'
                ? ['dc-verify=verify-token']
                : [];
        }
    });

    $this
        ->actingAs($owner)
        ->post(route('domains.verify', [$team, $domain]))
        ->assertRedirect(route('team-settings.edit', $team));

    expect($domain->fresh()->isVerified())->toBeTrue();
});

test('domain verification fails when the dns txt record is missing', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $domain = TenantDomain::factory()->create([
        'team_id' => $team->id,
        'hostname' => 'app.example.com',
    ]);

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this->app->instance(DnsRecordLookup::class, new class implements DnsRecordLookup
    {
        public function txtRecords(string $hostname): array
        {
            return [];
        }
    });

    $this
        ->actingAs($owner)
        ->post(route('domains.verify', [$team, $domain]))
        ->assertRedirect(route('team-settings.edit', $team));

    expect($domain->fresh()->isVerified())->toBeFalse();
});

test('members cannot add custom domains', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $member->switchTeam($team);

    $this
        ->actingAs($member)
        ->post(route('domains.store', $team), [
            'hostname' => 'app.example.com',
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('tenant_domains', [
        'hostname' => 'app.example.com',
    ]);
});

test('owners cannot manage another team domain', function () {
    $owner = User::factory()->create();
    $otherOwner = User::factory()->create();
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();
    $domain = TenantDomain::factory()->create([
        'team_id' => $otherTeam->id,
        'hostname' => 'other.example.com',
    ]);

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $otherTeam->members()->attach($otherOwner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->delete(route('domains.destroy', [$team, $domain]))
        ->assertNotFound();

    $this->assertDatabaseHas('tenant_domains', [
        'id' => $domain->id,
        'hostname' => 'other.example.com',
    ]);
});

test('verified custom domains resolve the tenant from the host', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['slug' => 'acme']);

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    TenantDomain::factory()->verified()->create([
        'team_id' => $team->id,
        'hostname' => 'app.customer.test',
    ]);

    $this
        ->actingAs($owner)
        ->get('http://app.customer.test/'.$team->slug.'/dashboard')
        ->assertOk();
});

test('unverified custom domains do not resolve the tenant from the host', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['slug' => 'acme']);
    $otherTeam = Team::factory()->create(['slug' => 'other']);

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    TenantDomain::factory()->create([
        'team_id' => $otherTeam->id,
        'hostname' => 'app.customer.test',
    ]);

    $this
        ->actingAs($owner)
        ->get('http://app.customer.test/'.$team->slug.'/dashboard')
        ->assertOk();
});

test('host and path tenants that disagree fail closed', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['slug' => 'acme']);
    $otherTeam = Team::factory()->create(['slug' => 'other']);

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $otherTeam->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    TenantDomain::factory()->verified()->create([
        'team_id' => $otherTeam->id,
        'hostname' => 'app.customer.test',
    ]);

    $this
        ->actingAs($owner)
        ->get('http://app.customer.test/'.$team->slug.'/dashboard')
        ->assertNotFound();
});

test('subdomain hosts resolve the tenant from the team slug', function () {
    config(['product.identification' => 'subdomain']);

    $owner = User::factory()->create();
    $team = Team::factory()->create(['slug' => 'acme']);

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->get('http://acme.saas.test/'.$team->slug.'/dashboard')
        ->assertOk();
});

test('path identification ignores host based tenant resolution', function () {
    config([
        'product.identification' => 'path',
        'product.modules.domains' => true,
    ]);

    $owner = User::factory()->create();
    $team = Team::factory()->create(['slug' => 'acme']);
    $otherTeam = Team::factory()->create(['slug' => 'other']);

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    TenantDomain::factory()->verified()->create([
        'team_id' => $otherTeam->id,
        'hostname' => 'app.customer.test',
    ]);

    $this
        ->actingAs($owner)
        ->get('http://app.customer.test/'.$team->slug.'/dashboard')
        ->assertOk();
});

test('domain routes are unavailable when the domains module is disabled', function () {
    config(['product.modules.domains' => false]);

    $owner = User::factory()->create();

    $this
        ->actingAs($owner)
        ->post(route('domains.store', $owner->currentTeam), [
            'hostname' => 'app.example.com',
        ])
        ->assertNotFound();
});

test('reserved hostnames are rejected', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->from(route('team-settings.edit', $team))
        ->post(route('domains.store', $team), [
            'hostname' => 'acme.saas.test',
        ])
        ->assertRedirect(route('team-settings.edit', $team))
        ->assertSessionHasErrors('hostname');
});
