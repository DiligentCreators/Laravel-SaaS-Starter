<?php

use App\Enums\TeamRole;
use App\Mail\TestMail;
use App\Models\ProductSetting;
use App\Models\Team;
use App\Models\TeamMailSetting;
use App\Models\User;
use App\Support\Contracts\HostAddressResolver;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\FakeHostAddressResolver;

test('owners can view workspace mail settings without secrets', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);
    ProductSetting::factory()->create(['allow_workspace_mail_override' => true]);
    TeamMailSetting::factory()->customSmtp()->create(['team_id' => $team->id]);

    $this
        ->actingAs($owner)
        ->get(route('team-settings.edit', ['current_team' => $team, 'tab' => 'mail']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tenant-settings/edit')
            ->where('tab', 'mail')
            ->where('mail.settings.smtp_password_configured', true)
            ->where('mail.settings.smtp_password_last_four', 'cret')
            ->missing('mail.settings.smtp_password')
            ->missing('mail.settings.postmark_token')
            ->missing('mail.settings.mailgun_secret'));
});

test('owners can save custom workspace mail and keep a blank secret', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);
    ProductSetting::factory()->create(['allow_workspace_mail_override' => true]);
    TeamMailSetting::factory()->customSmtp()->create([
        'team_id' => $team->id,
        'smtp_password' => 'workspace-smtp-secret',
    ]);

    $this
        ->actingAs($owner)
        ->put(route('team-settings.mail.update', $team), [
            'use_platform_default' => false,
            'mailer' => 'smtp',
            'from_address' => 'workspace@example.com',
            'from_name' => 'Workspace',
            'smtp_host' => 'smtp.example.com',
            'smtp_port' => 587,
            'smtp_username' => 'workspace',
            'smtp_password' => '',
            'smtp_scheme' => 'smtp',
        ])
        ->assertRedirect(route('team-settings.edit', ['current_team' => $team, 'tab' => 'mail']));

    $settings = TeamMailSetting::query()->withoutTenantScope()->where('team_id', $team->id)->first();

    expect($settings?->smtp_password)->toBe('workspace-smtp-secret')
        ->and($settings?->from_name)->toBe('Workspace');
});

test('custom workspace mail is rejected when overrides are disabled', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);
    ProductSetting::factory()->create(['allow_workspace_mail_override' => false]);

    $this
        ->actingAs($owner)
        ->from(route('team-settings.edit', ['current_team' => $team, 'tab' => 'mail']))
        ->put(route('team-settings.mail.update', $team), [
            'use_platform_default' => false,
            'mailer' => 'smtp',
            'from_address' => 'workspace@example.com',
            'from_name' => 'Workspace',
            'smtp_host' => 'smtp.example.com',
            'smtp_port' => 587,
        ])
        ->assertRedirect(route('team-settings.edit', ['current_team' => $team, 'tab' => 'mail']))
        ->assertSessionHasErrors('use_platform_default');
});

test('members cannot update workspace mail settings', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $team->members()->attach($member, ['role' => TeamRole::Member->value]);
    $member->switchTeam($team);
    ProductSetting::factory()->create(['allow_workspace_mail_override' => true]);

    $this
        ->actingAs($member)
        ->put(route('team-settings.mail.update', $team), [
            'use_platform_default' => true,
        ])
        ->assertForbidden();
});

test('changing the smtp host clears a blank password instead of reusing it', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);
    ProductSetting::factory()->create(['allow_workspace_mail_override' => true]);
    TeamMailSetting::factory()->customSmtp()->create([
        'team_id' => $team->id,
        'smtp_host' => 'smtp.example.com',
        'smtp_password' => 'workspace-smtp-secret',
    ]);

    $resolver = app(HostAddressResolver::class);
    if ($resolver instanceof FakeHostAddressResolver) {
        $resolver->set('smtp.other-example.com', ['93.184.216.35']);
    }

    $this
        ->actingAs($owner)
        ->from(route('team-settings.edit', ['current_team' => $team, 'tab' => 'mail']))
        ->put(route('team-settings.mail.update', $team), [
            'use_platform_default' => false,
            'mailer' => 'smtp',
            'from_address' => 'workspace@example.com',
            'from_name' => 'Workspace',
            'smtp_host' => 'smtp.other-example.com',
            'smtp_port' => 587,
            'smtp_username' => 'workspace',
            'smtp_password' => '',
            'smtp_scheme' => 'smtp',
        ])
        ->assertRedirect(route('team-settings.edit', ['current_team' => $team, 'tab' => 'mail']))
        ->assertSessionHasErrors('smtp_password');

    $settings = TeamMailSetting::query()->withoutTenantScope()->where('team_id', $team->id)->first();

    expect($settings?->smtp_host)->toBe('smtp.example.com')
        ->and($settings?->smtp_password)->toBe('workspace-smtp-secret');
});

test('owners cannot update another workspace mail settings', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->put(route('team-settings.mail.update', $otherTeam), [
            'use_platform_default' => true,
        ])
        ->assertForbidden();
});

test('owners can send a workspace test email', function () {
    Mail::fake();

    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->post(route('team-settings.mail.test', $team), [
            'recipient' => 'owner@example.com',
        ])
        ->assertRedirect(route('team-settings.edit', ['current_team' => $team, 'tab' => 'mail']));

    Mail::assertSent(TestMail::class);
});

test('owners can rename a workspace without changing the slug', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['name' => 'Northwind', 'slug' => 'northwind']);
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);

    $this
        ->actingAs($owner)
        ->patch(route('team-settings.update', $team), [
            'name' => 'Northwind Traders',
            'timezone' => 'UTC',
            'locale' => 'en',
        ])
        ->assertRedirect(route('team-settings.edit', $team));

    expect($team->fresh())
        ->name->toBe('Northwind Traders')
        ->slug->toBe('northwind');
});
