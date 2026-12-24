<?php

use App\Enums\TeamRole;
use App\Models\EmailLog;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('platform admins can view central email logs', function () {
    $admin = User::factory()->platformAdmin()->create();
    $centralLog = EmailLog::factory()->central()->create();
    $team = Team::factory()->create();
    $tenantLog = EmailLog::factory()->tenant($team)->create();

    expect(Gate::forUser($admin)->allows('viewCentral', EmailLog::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('view', $centralLog))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('view', $tenantLog))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('view', [$tenantLog, $team]))->toBeFalse();
});

test('regular users cannot view central email logs', function () {
    $user = User::factory()->create();
    $centralLog = EmailLog::factory()->central()->create();

    expect(Gate::forUser($user)->allows('viewCentral', EmailLog::class))->toBeFalse()
        ->and(Gate::forUser($user)->allows('view', $centralLog))->toBeFalse();
});

test('tenant owners and admins can view their tenant email logs', function (TeamRole $role) {
    $user = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($user, ['role' => $role->value]);
    $tenantLog = EmailLog::factory()->tenant($team)->create();
    $centralLog = EmailLog::factory()->central()->create();

    expect(Gate::forUser($user)->allows('viewAny', [EmailLog::class, $team]))->toBeTrue()
        ->and(Gate::forUser($user)->allows('view', [$tenantLog, $team]))->toBeTrue()
        ->and(Gate::forUser($user)->allows('view', [$centralLog, $team]))->toBeFalse();
})->with([TeamRole::Owner, TeamRole::Admin]);

test('tenant members cannot view tenant email logs', function () {
    $member = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $tenantLog = EmailLog::factory()->tenant($team)->create();

    expect(Gate::forUser($member)->allows('viewAny', [EmailLog::class, $team]))->toBeFalse()
        ->and(Gate::forUser($member)->allows('view', [$tenantLog, $team]))->toBeFalse();
});

test('a tenant owner cannot view another tenant email log', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $otherLog = EmailLog::factory()->tenant($otherTeam)->create();

    expect(Gate::forUser($owner)->allows('view', [$otherLog, $team]))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('viewAny', [EmailLog::class, $otherTeam]))->toBeFalse();
});
