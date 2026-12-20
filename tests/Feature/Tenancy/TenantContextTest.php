<?php

use App\Enums\TeamRole;
use App\Exceptions\MissingTenantContextException;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Tenancy\TenantCache;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantStorage;

test('tenant cache keys are isolated by team', function () {
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();
    $context = app(TenantContext::class);
    $cache = app(TenantCache::class);

    $context->set($team);
    $teamKey = $cache->key('dashboard');

    $context->set($otherTeam);

    expect($teamKey)->toBe('tenant:'.$team->id.':dashboard')
        ->and($cache->key('dashboard'))->toBe('tenant:'.$otherTeam->id.':dashboard')
        ->and($cache->key('dashboard'))->not->toBe($teamKey);
});

test('tenant cache keys require a tenant context', function () {
    app(TenantCache::class)->key('dashboard');
})->throws(MissingTenantContextException::class);

test('tenant storage paths require a tenant context', function () {
    app(TenantStorage::class)->path('exports/teams.json');
})->throws(MissingTenantContextException::class);

test('tenant storage paths stay inside the current team prefix', function () {
    $team = Team::factory()->create();

    app(TenantContext::class)->set($team);

    expect(app(TenantStorage::class)->path('exports/teams.json'))
        ->toBe('tenants/'.$team->id.'/exports/teams.json');
});

test('queued jobs restore the tenant that dispatched them', function () {
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();
    $owner = User::factory()->create();
    $otherOwner = User::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $otherTeam->members()->attach($otherOwner, ['role' => TeamRole::Owner->value]);

    TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'invited_by' => $owner->id,
    ]);
    TeamInvitation::factory()->create([
        'team_id' => $otherTeam->id,
        'invited_by' => $otherOwner->id,
    ]);

    $context = app(TenantContext::class);
    $context->set($team);

    dispatch(function (): void {
        cache()->put('tenant_job_team_id', app(TenantContext::class)->id());
        cache()->put('tenant_job_invitation_count', TeamInvitation::query()->count());
    });

    expect(cache()->get('tenant_job_team_id'))->toBe($team->id)
        ->and(cache()->get('tenant_job_invitation_count'))->toBe(1)
        ->and($context->id())->toBe($team->id);
});

test('queued jobs without a tenant cannot list tenant rows', function () {
    $team = Team::factory()->create();
    $owner = User::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    TeamInvitation::factory()->create([
        'team_id' => $team->id,
        'invited_by' => $owner->id,
    ]);

    dispatch(function (): void {
        cache()->put('tenant_job_invitation_count', TeamInvitation::query()->count());
    });

    expect(cache()->get('tenant_job_invitation_count'))->toBe(0);
});
