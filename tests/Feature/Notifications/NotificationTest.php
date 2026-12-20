<?php

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use App\Notifications\Teams\MemberSuspended;
use Inertia\Testing\AssertableInertia as Assert;

test('suspending a member sends a database notification', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();

    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);

    $this
        ->actingAs($owner)
        ->post(route('teams.members.suspend', [$team, $member]))
        ->assertRedirect();

    expect($member->fresh()->notifications)->toHaveCount(1)
        ->and($member->fresh()->notifications->first()->type)->toBe(MemberSuspended::class);
});

test('users can view their notifications', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();

    $user->notify(new MemberSuspended($team));

    $this
        ->actingAs($user)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notifications/index')
            ->has('notifications', 1)
            ->where('notifications.0.message', 'You were suspended from '.$team->name.'.'));
});

test('users can mark their notifications as read', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();

    $user->notify(new MemberSuspended($team));
    $notification = $user->notifications()->first();

    $this
        ->actingAs($user)
        ->from(route('notifications.index'))
        ->post(route('notifications.read', $notification->id))
        ->assertRedirect(route('notifications.index'));

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('users cannot mark another user notification as read', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $team = Team::factory()->create();

    $otherUser->notify(new MemberSuspended($team));
    $notification = $otherUser->notifications()->first();

    $this
        ->actingAs($user)
        ->post(route('notifications.read', $notification->id))
        ->assertNotFound();

    expect($notification->fresh()->read_at)->toBeNull();
});

test('guests are redirected to login from notifications', function () {
    $this
        ->get(route('notifications.index'))
        ->assertRedirect(route('login'));
});
