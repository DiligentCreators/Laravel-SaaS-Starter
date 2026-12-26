<?php

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use App\Models\WorkspaceWebhook;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

test('owners can create a webhook and see the signing secret once', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->post(route('team-settings.webhooks.store', $team), [
            'url' => 'https://example.com/hooks',
            'description' => 'CRM',
            'events' => ['team.settings.updated'],
        ])
        ->assertRedirect(route('team-settings.edit', ['current_team' => $team, 'tab' => 'integrations']))
        ->assertSessionHas('webhookSecret');

    $webhook = WorkspaceWebhook::query()->withoutTenantScope()->where('team_id', $team->id)->first();

    expect($webhook)->not->toBeNull()
        ->and($webhook?->signing_secret)->toStartWith('whsec_');

    $secret = $webhook?->signing_secret;

    $this
        ->actingAs($owner)
        ->get(route('team-settings.edit', ['current_team' => $team, 'tab' => 'integrations']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant-settings/edit')
            ->has('webhooks', 1)
            ->where('webhooks.0.secretLastFour', $webhook?->secret_last_four)
            ->missing('webhooks.0.signing_secret')
            ->missing('webhooks.0.signingSecret'));

    $this
        ->actingAs($owner)
        ->get(route('team-settings.edit', ['current_team' => $team, 'tab' => 'integrations']))
        ->assertOk()
        ->assertDontSee((string) $secret, false);
});

test('webhook urls must be public https endpoints', function (string $url) {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->from(route('team-settings.edit', ['current_team' => $team, 'tab' => 'integrations']))
        ->post(route('team-settings.webhooks.store', $team), [
            'url' => $url,
            'events' => ['team.settings.updated'],
        ])
        ->assertRedirect(route('team-settings.edit', ['current_team' => $team, 'tab' => 'integrations']))
        ->assertSessionHasErrors('url');

    expect(WorkspaceWebhook::query()->withoutTenantScope()->count())->toBe(0);
})->with([
    'http://example.com/hooks',
    'https://localhost/hooks',
    'https://127.0.0.1/hooks',
    'https://10.0.0.8/hooks',
    'https://192.168.1.20/hooks',
    'https://169.254.169.254/latest',
    'https://[::1]/hooks',
    'https://100.64.0.12/hooks',
]);

test('members cannot manage workspace webhooks', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $member->switchTeam($team);

    $this
        ->actingAs($member)
        ->post(route('team-settings.webhooks.store', $team), [
            'url' => 'https://example.com/hooks',
            'events' => ['team.settings.updated'],
        ])
        ->assertForbidden();
});

test('a workspace cannot update another workspace webhook', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);
    $foreign = WorkspaceWebhook::factory()->create(['team_id' => $otherTeam->id]);

    $this
        ->actingAs($owner)
        ->patch(route('team-settings.webhooks.update', [$team, $foreign]), [
            'url' => 'https://example.com/other',
            'events' => ['team.settings.updated'],
        ])
        ->assertNotFound();
});

test('webhook test deliveries revalidate the url and do not follow redirects', function () {
    Http::fake([
        'https://example.com/hooks' => Http::response('nope', 302, [
            'Location' => 'https://127.0.0.1/admin',
        ]),
    ]);

    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);
    $webhook = WorkspaceWebhook::factory()->create([
        'team_id' => $team->id,
        'url' => 'https://example.com/hooks',
    ]);

    $this
        ->actingAs($owner)
        ->post(route('team-settings.webhooks.test', [$team, $webhook]))
        ->assertRedirect(route('team-settings.edit', ['current_team' => $team, 'tab' => 'integrations']));

    Http::assertSentCount(1);

    $this->assertDatabaseHas('workspace_webhook_deliveries', [
        'workspace_webhook_id' => $webhook->id,
        'status' => 'failed',
    ]);
});

test('guests are redirected to login from workspace webhooks', function () {
    $team = Team::factory()->create();

    $this
        ->post(route('team-settings.webhooks.store', $team), [
            'url' => 'https://example.com/hooks',
            'events' => ['team.settings.updated'],
        ])
        ->assertRedirect(route('login'));
});
