<?php

use App\Enums\EmailLogOrigin;
use App\Enums\TeamRole;
use App\Models\EmailLog;
use App\Models\ProductSetting;
use App\Models\Team;
use App\Models\User;
use App\Notifications\Auth\ResetPassword;
use App\Notifications\Auth\VerifyEmail;
use App\Product\ApplyProductSettings;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Notifications\ResetPassword as FrameworkResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail as FrameworkVerifyEmail;
use Illuminate\Support\Facades\Notification;

test('password reset on a tenant host is handled on that host and never logged for that workspace', function () {
    ProductSetting::factory()->withOptionalModules()->create([
        'identification' => 'subdomain',
        'central_domain' => 'saas.test',
    ]);
    app(ApplyProductSettings::class)->apply();

    $owner = User::factory()->create();
    $team = Team::factory()->create(['slug' => 'acme']);
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $victim = User::factory()->create(['email' => 'victim@example.com']);

    $reset = $this
        ->post('http://acme.saas.test/forgot-password', [
            'email' => $victim->email,
        ]);

    $reset->assertRedirect();
    expect(parse_url((string) $reset->headers->get('Location'), PHP_URL_HOST))->not->toBe('saas.test');

    expect(EmailLog::query()->where('origin', EmailLogOrigin::Tenant)->count())->toBe(0);

    $log = EmailLog::query()->where('origin', EmailLogOrigin::Central)->latest('id')->first();

    expect($log)->not->toBeNull()
        ->and($log?->team_id)->toBeNull()
        ->and($log?->html_body ?? '')->not->toContain('reset-password')
        ->and($log?->text_body ?? '')->not->toContain('reset-password');
});

test('password reset requested on a tenant host emails a central reset link', function () {
    Notification::fake();

    ProductSetting::factory()->withOptionalModules()->create([
        'identification' => 'subdomain',
        'central_domain' => 'saas.test',
    ]);
    app(ApplyProductSettings::class)->apply();
    config(['app.url' => 'http://saas.test']);

    $owner = User::factory()->create();
    $team = Team::factory()->create(['slug' => 'acme']);
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);
    $victim = User::factory()->create(['email' => 'victim@example.com']);

    $this
        ->post('http://acme.saas.test/forgot-password', [
            'email' => $victim->email,
        ])
        ->assertRedirect();

    Notification::assertSentTo($victim, ResetPassword::class, function (ResetPassword $notification) use ($victim): bool {
        $url = $notification->toMail($victim)->actionUrl;

        return is_string($url)
            && str_starts_with($url, 'http://saas.test/reset-password/')
            && ! str_contains($url, 'acme.saas.test');
    });
});

test('email verification requested on a tenant host emails a central signed link', function () {
    Notification::fake();

    ProductSetting::factory()->withOptionalModules()->create([
        'identification' => 'subdomain',
        'central_domain' => 'saas.test',
    ]);
    app(ApplyProductSettings::class)->apply();
    config(['app.url' => 'http://saas.test']);

    $user = User::factory()->unverified()->create();
    $team = Team::factory()->create(['slug' => 'acme']);
    $team->members()->attach($user, ['role' => TeamRole::Owner->value]);
    $user->switchTeam($team);

    $this
        ->actingAs($user)
        ->post('http://acme.saas.test/email/verification-notification')
        ->assertRedirect();

    $verificationUrl = null;

    Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user, &$verificationUrl): bool {
        $verificationUrl = $notification->toMail($user)->actionUrl;

        return is_string($verificationUrl)
            && str_starts_with($verificationUrl, 'http://saas.test/email/verify/')
            && ! str_contains($verificationUrl, 'acme.saas.test');
    });

    expect($verificationUrl)->toBeString();

    $this
        ->actingAs($user)
        ->get($verificationUrl)
        ->assertRedirect();

    expect($user->fresh()?->hasVerifiedEmail())->toBeTrue();
});

test('framework auth notifications also build links on the central host', function () {
    ProductSetting::factory()->withOptionalModules()->create([
        'identification' => 'subdomain',
        'central_domain' => 'saas.test',
    ]);
    app(ApplyProductSettings::class)->apply();
    config(['app.url' => 'http://saas.test']);

    $user = User::factory()->unverified()->create();

    $this->get('http://acme.saas.test/login')->assertOk();

    $resetUrl = (new FrameworkResetPassword('framework-reset-token'))->toMail($user)->actionUrl;
    $verifyUrl = (new FrameworkVerifyEmail)->toMail($user)->actionUrl;

    expect($resetUrl)->toStartWith('http://saas.test/reset-password/')
        ->and($verifyUrl)->toStartWith('http://saas.test/email/verify/');
});

test('password reset mail stays central even when a tenant context is bound', function () {
    $team = Team::factory()->create();
    $user = User::factory()->create();
    $token = 'plain-reset-token-value-1234567890';

    app(TenantContext::class)->set($team);

    $user->notifyNow(new ResetPassword($token));

    $log = EmailLog::query()->latest('id')->first();

    expect($log)->not->toBeNull()
        ->and($log?->origin)->toBe(EmailLogOrigin::Central)
        ->and($log?->team_id)->toBeNull()
        ->and(($log?->html_body ?? '').($log?->text_body ?? ''))->not->toContain($token);
});

test('existing tenant stamped auth mail is neutralized without deleting unrelated logs', function () {
    $team = Team::factory()->create();

    $authLog = EmailLog::factory()->tenant($team)->create([
        'subject' => 'Reset Password Notification',
        'html_body' => '<a href="https://saas.test/reset-password/leaked-reset-token">Reset</a>',
        'text_body' => 'https://saas.test/reset-password/leaked-reset-token',
    ]);
    $inviteLog = EmailLog::factory()->tenant($team)->create([
        'subject' => 'You have been invited',
        'html_body' => '<p>Join the workspace</p>',
        'text_body' => 'Join the workspace',
    ]);

    $migration = include database_path('migrations/2026_12_26_000831_neutralize_tenant_stamped_auth_email_logs.php');
    $migration->up();

    expect($authLog->fresh())
        ->origin->toBe(EmailLogOrigin::Central)
        ->team_id->toBeNull()
        ->and($authLog->fresh()?->html_body)->not->toContain('leaked-reset-token')
        ->and($inviteLog->fresh())
        ->origin->toBe(EmailLogOrigin::Tenant)
        ->team_id->toBe($team->id);
});
