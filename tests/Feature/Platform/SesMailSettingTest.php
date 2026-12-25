<?php

use App\Enums\EmailLogOrigin;
use App\Enums\MailDelivery;
use App\Enums\MailDriver;
use App\Enums\TeamRole;
use App\Mail\ApplyMailSettings;
use App\Mail\TestMail;
use App\Models\EmailLog;
use App\Models\MailSetting;
use App\Models\Team;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

test('platform admins can save encrypted ses mail settings', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->put(route('platform.mail.update'), [
            'mailer' => MailDriver::Ses->value,
            'delivery' => MailDelivery::Request->value,
            'from_address' => 'mail@example.com',
            'from_name' => 'Example SaaS',
            'ses_key' => 'AKIATESTACCESSKEY',
            'ses_secret' => 'ses-secret-access-key',
            'ses_region' => 'eu-west-1',
        ])
        ->assertRedirect(route('platform.mail.edit'));

    $settings = MailSetting::query()->first();

    expect($settings)->not->toBeNull()
        ->and($settings->mailer)->toBe(MailDriver::Ses)
        ->and($settings->ses_key)->toBe('AKIATESTACCESSKEY')
        ->and($settings->ses_secret)->toBe('ses-secret-access-key')
        ->and($settings->ses_region)->toBe('eu-west-1');

    $this->assertDatabaseMissing('mail_settings', [
        'ses_key' => 'AKIATESTACCESSKEY',
    ]);
    $this->assertDatabaseMissing('mail_settings', [
        'ses_secret' => 'ses-secret-access-key',
    ]);
});

test('blank ses secrets keep the saved values', function () {
    $admin = User::factory()->platformAdmin()->create();
    MailSetting::factory()->ses()->create();

    $this
        ->actingAs($admin)
        ->put(route('platform.mail.update'), [
            'mailer' => MailDriver::Ses->value,
            'delivery' => MailDelivery::Request->value,
            'from_address' => 'mail@example.com',
            'from_name' => 'Example SaaS',
            'ses_key' => '',
            'ses_secret' => '',
            'ses_region' => 'us-east-1',
        ])
        ->assertRedirect(route('platform.mail.edit'));

    $settings = MailSetting::query()->first();

    expect($settings?->ses_key)->toBe('AKIATESTACCESSKEY')
        ->and($settings?->ses_secret)->toBe('ses-secret-access-key');
});

test('ses settings require credentials and a region', function () {
    $admin = User::factory()->platformAdmin()->create();
    config([
        'services.ses.key' => null,
        'services.ses.secret' => null,
    ]);

    $this
        ->actingAs($admin)
        ->from(route('platform.mail.edit'))
        ->put(route('platform.mail.update'), [
            'mailer' => MailDriver::Ses->value,
            'delivery' => MailDelivery::Request->value,
            'from_address' => 'mail@example.com',
            'from_name' => 'Example SaaS',
        ])
        ->assertRedirect(route('platform.mail.edit'))
        ->assertSessionHasErrors([
            'ses_region' => 'Enter the Amazon SES region.',
            'ses_key' => 'Enter the Amazon SES access key ID.',
            'ses_secret' => 'Enter the Amazon SES secret access key.',
        ]);
});

test('invalid ses region is rejected', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.mail.edit'))
        ->put(route('platform.mail.update'), [
            'mailer' => MailDriver::Ses->value,
            'delivery' => MailDelivery::Request->value,
            'from_address' => 'mail@example.com',
            'from_name' => 'Example SaaS',
            'ses_key' => 'AKIATESTACCESSKEY',
            'ses_secret' => 'ses-secret-access-key',
            'ses_region' => 'not a region',
        ])
        ->assertRedirect(route('platform.mail.edit'))
        ->assertSessionHasErrors([
            'ses_region' => 'Enter a valid Amazon SES region, such as us-east-1.',
        ]);
});

test('saved ses settings are applied to the mail configuration', function () {
    MailSetting::factory()->ses()->create([
        'ses_region' => 'ap-southeast-1',
    ]);

    app(ApplyMailSettings::class)->apply();

    expect(config('mail.default'))->toBe('ses')
        ->and(config('mail.mailers.ses.transport'))->toBe('ses')
        ->and(config('services.ses.key'))->toBe('AKIATESTACCESSKEY')
        ->and(config('services.ses.secret'))->toBe('ses-secret-access-key')
        ->and(config('services.ses.region'))->toBe('ap-southeast-1');
});

test('ses settings fall back to aws config when stored values are blank', function () {
    config([
        'services.ses.key' => 'AWSFALLBACKKEY',
        'services.ses.secret' => 'aws-fallback-secret',
        'services.ses.region' => 'us-west-2',
    ]);

    MailSetting::factory()->create([
        'mailer' => MailDriver::Ses,
        'ses_key' => null,
        'ses_secret' => null,
        'ses_region' => null,
    ]);

    app(ApplyMailSettings::class)->apply();

    expect(config('services.ses.key'))->toBe('AWSFALLBACKKEY')
        ->and(config('services.ses.secret'))->toBe('aws-fallback-secret')
        ->and(config('services.ses.region'))->toBe('us-west-2');
});

test('mail settings form never returns ses secrets', function () {
    $admin = User::factory()->platformAdmin()->create();
    MailSetting::factory()->ses()->create();

    $this
        ->actingAs($admin)
        ->followingRedirects()
        ->get(route('platform.mail.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/settings/index')
            ->where('tab', 'mail')
            ->missing('mail.settings.ses_key')
            ->missing('mail.settings.ses_secret')
            ->where('mail.settings.ses_key_configured', true)
            ->where('mail.settings.ses_secret_configured', true)
            ->where('mail.settings.ses_region', 'us-east-1'));
});

test('platform admins can send a ses test email without a network call', function () {
    Mail::fake();
    MailSetting::factory()->ses()->create();
    app(ApplyMailSettings::class)->apply();

    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->post(route('platform.mail.test'), [
            'recipient' => 'ops@example.com',
        ])
        ->assertRedirect(route('platform.mail.edit'));

    Mail::assertSent(TestMail::class, fn (TestMail $mail) => $mail->hasTo('ops@example.com'));
});

test('ses mail is stamped as central', function () {
    MailSetting::factory()->ses()->create();
    app(ApplyMailSettings::class)->apply();
    config(['mail.mailers.ses.transport' => 'array']);
    Mail::purge('ses');

    Mail::to('ops@example.com')->send(new TestMail);

    $log = EmailLog::query()->first();

    expect($log)->not->toBeNull()
        ->and($log->origin)->toBe(EmailLogOrigin::Central)
        ->and($log->team_id)->toBeNull()
        ->and($log->mailer)->toBe('ses');
});

test('ses mail is stamped with the current tenant', function () {
    MailSetting::factory()->ses()->create();
    app(ApplyMailSettings::class)->apply();
    config(['mail.mailers.ses.transport' => 'array']);
    Mail::purge('ses');

    $owner = User::factory()->create();
    $team = Team::factory()->create();
    $team->members()->attach($owner, ['role' => TeamRole::Owner->value]);

    $this->actingAs($owner);
    app(TenantContext::class)->set($team);

    Mail::to('member@example.com')->send(new TestMail);

    $log = EmailLog::query()->first();

    expect($log)->not->toBeNull()
        ->and($log->origin)->toBe(EmailLogOrigin::Tenant)
        ->and($log->team_id)->toBe($team->id)
        ->and($log->mailer)->toBe('ses');
});
