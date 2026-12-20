<?php

use App\Enums\TeamRole;
use App\Models\SupportRequest;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config([
        'product.modules.support' => true,
        'product.support.address' => 'support@example.com',
    ]);
});

test('members can submit a support request', function () {
    Mail::fake();

    $user = User::factory()->create();
    $team = $user->currentTeam;

    $this
        ->actingAs($user)
        ->post(route('support.store', $team), [
            'subject' => 'Cannot invite a teammate',
            'message' => 'The invitation form returns an error.',
        ])
        ->assertRedirect(route('support.index', $team));

    $this->assertDatabaseHas('support_requests', [
        'team_id' => $team->id,
        'user_id' => $user->id,
        'subject' => 'Cannot invite a teammate',
    ]);
});

test('support requests require a subject and message', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->from(route('support.index', $user->currentTeam))
        ->post(route('support.store', $user->currentTeam), [])
        ->assertRedirect(route('support.index', $user->currentTeam))
        ->assertSessionHasErrors(['subject', 'message']);
});

test('members cannot submit support requests for another team', function () {
    $user = User::factory()->create();
    $otherTeam = Team::factory()->create();
    $otherOwner = User::factory()->create();
    $otherTeam->members()->attach($otherOwner, ['role' => TeamRole::Owner->value]);

    $this
        ->actingAs($user)
        ->post(route('support.store', $otherTeam), [
            'subject' => 'Cross tenant',
            'message' => 'This should not be stored.',
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('support_requests', [
        'subject' => 'Cross tenant',
    ]);
});

test('support index only shows the current team requests', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    SupportRequest::factory()->create([
        'team_id' => $user->currentTeam->id,
        'user_id' => $user->id,
        'subject' => 'Visible request',
    ]);

    SupportRequest::factory()->create([
        'team_id' => $otherUser->currentTeam->id,
        'user_id' => $otherUser->id,
        'subject' => 'Hidden request',
    ]);

    $this
        ->actingAs($user)
        ->get(route('support.index', $user->currentTeam))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('support/index')
            ->has('requests', 1)
            ->where('requests.0.subject', 'Visible request'));
});
