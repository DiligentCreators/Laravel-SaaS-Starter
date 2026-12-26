<?php

use App\Enums\EmailLogOrigin;
use App\Enums\EmailLogStatus;
use App\Enums\TeamRole;
use App\Mail\TestMail;
use App\Mail\WorkspaceMailSender;
use App\Models\EmailLog;
use App\Models\ProductSetting;
use App\Models\Team;
use App\Models\TeamMailSetting;
use App\Models\User;
use App\Notifications\Teams\TeamInvitation as TeamInvitationNotification;
use App\Support\Contracts\HostAddressResolver;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\Support\FakeHostAddressResolver;

function enableWorkspaceSmtp(Team $team, string $host = 'smtp.example.com', int $port = 587): TeamMailSetting
{
    ProductSetting::factory()->create(['allow_workspace_mail_override' => true]);

    return TeamMailSetting::factory()->customSmtp()->create([
        'team_id' => $team->id,
        'smtp_host' => $host,
        'smtp_port' => $port,
    ]);
}

test('auth contact and platform mail do not use the workspace mailer', function () {
    config(['product.support.address' => 'support@example.com']);

    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);
    enableWorkspaceSmtp($team);
    $victim = User::factory()->create();
    $admin = User::factory()->platformAdmin()->create();

    $this->post(route('password.email'), ['email' => $victim->email])->assertRedirect();

    $authLog = EmailLog::query()->latest('id')->first();

    expect($authLog)->not->toBeNull()
        ->and($authLog?->origin)->toBe(EmailLogOrigin::Central)
        ->and($authLog?->mailer)->not->toBe('smtp');

    $this
        ->post(route('contact.store'), [
            'name' => 'Visitor',
            'email' => 'visitor@example.com',
            'subject' => 'Hello',
            'message' => 'Please contact me.',
        ])
        ->assertRedirect(route('contact'));

    $contactLog = EmailLog::query()->latest('id')->first();

    expect($contactLog?->mailer)->not->toBe('smtp');

    $this
        ->actingAs($admin)
        ->post(route('platform.mail.test'), [
            'recipient' => 'ops@example.com',
        ])
        ->assertRedirect(route('platform.mail.edit'));

    $platformLog = EmailLog::query()->latest('id')->first();

    expect($platformLog?->origin)->toBe(EmailLogOrigin::Central)
        ->and($platformLog?->mailer)->not->toBe('smtp');
});

test('allowlisted workspace mail uses the workspace provider', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);
    enableWorkspaceSmtp($team);

    $this
        ->actingAs($owner)
        ->post(route('teams.invitations.store', $team), [
            'email' => 'invited@example.com',
            'role' => TeamRole::Member->value,
        ])
        ->assertRedirect();

    $log = EmailLog::query()->latest('id')->first();

    expect($log)->not->toBeNull()
        ->and($log?->origin)->toBe(EmailLogOrigin::Tenant)
        ->and($log?->team_id)->toBe($team->id)
        ->and($log?->mailer)->toBe('smtp');
});

test('workspace smtp settings reject private reserved and metadata hosts and ports', function (string $host, int $port) {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);
    ProductSetting::factory()->create(['allow_workspace_mail_override' => true]);

    $resolver = app(HostAddressResolver::class);
    if ($resolver instanceof FakeHostAddressResolver) {
        $resolver->set('loopback.example.test', ['127.0.0.1']);
        $resolver->set('private.example.test', ['10.0.0.8']);
        $resolver->set('cgnat.example.test', ['100.64.0.12']);
        $resolver->set('metadata.example.test', ['169.254.169.254']);
    }

    $this
        ->actingAs($owner)
        ->from(route('team-settings.edit', ['current_team' => $team, 'tab' => 'mail']))
        ->put(route('team-settings.mail.update', $team), [
            'use_platform_default' => false,
            'mailer' => 'smtp',
            'from_address' => 'workspace@example.com',
            'from_name' => 'Workspace',
            'smtp_host' => $host,
            'smtp_port' => $port,
            'smtp_username' => 'workspace',
            'smtp_password' => 'workspace-smtp-secret',
            'smtp_scheme' => 'smtp',
        ])
        ->assertRedirect(route('team-settings.edit', ['current_team' => $team, 'tab' => 'mail']))
        ->assertSessionHasErrors();

    expect(TeamMailSetting::query()->withoutTenantScope()->where('team_id', $team->id)->exists())->toBeFalse();
})->with([
    ['127.0.0.1', 587],
    ['loopback.example.test', 587],
    ['private.example.test', 587],
    ['cgnat.example.test', 587],
    ['metadata.example.test', 587],
    ['smtp.example.com', 25 + 1],
    ['smtp.example.com', 22],
]);

test('workspace smtp send rejects unsafe hosts and stores a generic failure', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $owner->switchTeam($team);
    ProductSetting::factory()->create(['allow_workspace_mail_override' => true]);
    TeamMailSetting::factory()->customSmtp()->create([
        'team_id' => $team->id,
        'smtp_host' => 'private.example.test',
        'smtp_port' => 587,
    ]);

    $resolver = app(HostAddressResolver::class);
    if ($resolver instanceof FakeHostAddressResolver) {
        $resolver->set('private.example.test', ['10.1.2.3']);
    }

    $logsBefore = EmailLog::query()->count();

    $this
        ->actingAs($owner)
        ->from(route('team-settings.edit', ['current_team' => $team, 'tab' => 'mail']))
        ->post(route('team-settings.mail.test', $team), [
            'recipient' => 'owner@example.com',
        ])
        ->assertRedirect(route('team-settings.edit', ['current_team' => $team, 'tab' => 'mail']))
        ->assertInertiaFlash('toast', [
            'type' => 'error',
            'message' => 'The test email could not be sent. Check the mail settings and logs.',
        ]);

    expect(EmailLog::query()->count())->toBe($logsBefore + 1);

    $log = EmailLog::query()->latest('id')->first();

    expect($log)->not->toBeNull();

    expect($log->status)->toBe(EmailLogStatus::Failed)
        ->and($log->failed_at)->not->toBeNull()
        ->and($log->sent_at)->toBeNull()
        ->and($log->origin)->toBe(EmailLogOrigin::Tenant)
        ->and($log->team_id)->toBe($team->id)
        ->and($log->error)->toBe(WorkspaceMailSender::FAILURE_MESSAGE)
        ->and($log->error)->not->toContain('10.1.2.3')
        ->and($log->error)->not->toContain('SMTP')
        ->and($log->error)->not->toContain('private.example.test')
        ->and($log->error)->not->toContain('could not be used')
        ->and($log->error)->not->toContain('RuntimeException');
});

test('queued workspace mail uses the workspace provider and does not bleed into later jobs', function () {
    $ownerA = User::factory()->create();
    $teamA = Team::factory()->create();
    $teamA->members()->attach($ownerA, ['role' => TeamRole::Owner->value]);
    enableWorkspaceSmtp($teamA, 'smtp.example.com');

    $ownerB = User::factory()->create();
    $teamB = Team::factory()->create();
    $teamB->members()->attach($ownerB, ['role' => TeamRole::Owner->value]);
    TeamMailSetting::factory()->customSmtp()->create([
        'team_id' => $teamB->id,
        'smtp_host' => 'smtp.example.com',
        'from_address' => 'b@example.com',
    ]);

    $platformDefault = config('mail.default');
    $platformHost = config('mail.mailers.smtp.host');

    app(TenantContext::class)->set($teamA);
    Notification::route('mail', 'a@example.com')
        ->notify(new TeamInvitationNotification(
            $teamA->invitations()->create([
                'email' => 'a@example.com',
                'role' => TeamRole::Member->value,
                'invited_by' => $ownerA->id,
                'expires_at' => now()->addDay(),
            ]),
        ));

    $first = EmailLog::query()->latest('id')->first();

    expect($first?->mailer)->toBe('smtp')
        ->and($first?->team_id)->toBe($teamA->id)
        ->and(config('mail.default'))->toBe($platformDefault)
        ->and(config('mail.mailers.smtp.host'))->toBe($platformHost);

    app(TenantContext::class)->clear();
    Mail::to('ops@example.com')->send(new TestMail);

    $central = EmailLog::query()->latest('id')->first();

    expect($central?->origin)->toBe(EmailLogOrigin::Central)
        ->and($central?->mailer)->toBe($platformDefault)
        ->and(config('mail.mailers.smtp.host'))->toBe($platformHost);

    app(TenantContext::class)->set($teamB);
    Notification::route('mail', 'b@example.com')
        ->notify(new TeamInvitationNotification(
            $teamB->invitations()->create([
                'email' => 'b@example.com',
                'role' => TeamRole::Member->value,
                'invited_by' => $ownerB->id,
                'expires_at' => now()->addDay(),
            ]),
        ));

    $second = EmailLog::query()->latest('id')->first();

    expect($second?->mailer)->toBe('smtp')
        ->and($second?->team_id)->toBe($teamB->id)
        ->and(config('mail.default'))->toBe($platformDefault)
        ->and(config('mail.mailers.smtp.host'))->toBe($platformHost);
});
