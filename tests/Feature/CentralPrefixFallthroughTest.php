<?php

use App\Models\Team;
use App\Models\User;
use App\Notifications\Teams\MemberSuspended;
use Inertia\Testing\AssertableInertia as Assert;

test('signed in users can open notifications when the central prefix pattern is generic', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get('/notifications')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('notifications/index'));
});

test('guests are redirected to login from notifications when the central prefix pattern is generic', function () {
    $this
        ->get('/notifications')
        ->assertRedirect(route('login'));
});

test('unverified users are redirected to the verification prompt from appearance settings', function () {
    $user = User::factory()->unverified()->create();

    $this
        ->actingAs($user)
        ->get('/settings/appearance')
        ->assertRedirect(route('verification.notice'));
});

test('users can mark a notification as read through the notifications route', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();

    $user->notify(new MemberSuspended($team));
    $notification = $user->notifications()->first();

    $this
        ->actingAs($user)
        ->from('/notifications')
        ->post('/notifications/'.$notification->id.'/read')
        ->assertRedirect('/notifications');

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('guests receive a 404 for an unknown first url segment', function () {
    $this
        ->get('/unknown-segment')
        ->assertNotFound();
});
