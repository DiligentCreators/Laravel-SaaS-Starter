<?php

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('team owners can view billing for the current team', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->get(route('billing.show', $team))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('billing/show')
            ->where('plan.slug', 'free')
            ->where('usage.seatLimit', 3));
});

test('members cannot view team billing', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $member->switchTeam($team);

    $this
        ->actingAs($member)
        ->get(route('billing.show', $team))
        ->assertForbidden();
});

test('guests are redirected to login from billing', function () {
    $team = Team::factory()->create();

    $this
        ->get(route('billing.show', $team))
        ->assertRedirect(route('login'));
});

test('checkout fails closed when stripe is not configured', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->from(route('billing.show', $team))
        ->post(route('billing.checkout', $team), [
            'plan' => 'pro',
        ])
        ->assertRedirect(route('billing.show', $team));
});
