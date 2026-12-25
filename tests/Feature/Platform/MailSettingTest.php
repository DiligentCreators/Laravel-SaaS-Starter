<?php

use App\Enums\MailDelivery;
use App\Enums\MailDriver;
use App\Mail\ApplyMailSettings;
use App\Mail\MailDelivery as MailDeliveryService;
use App\Mail\TestMail;
use App\Models\MailSetting;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

test('platform admins can view mail settings', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->followingRedirects()
        ->get(route('platform.mail.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/settings/index')
            ->where('tab', 'mail')
            ->has('mail.settings')
            ->missing('mail.settings.postmark_token')
            ->missing('mail.settings.mailgun_secret')
            ->missing('mail.settings.smtp_password'));
});

test('regular users cannot view mail settings', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('platform.mail.edit'))
        ->assertNotFound();
});

test('guests are redirected to login from mail settings', function () {
    $this
        ->get(route('platform.mail.edit'))
        ->assertRedirect(route('login'));
});

test('platform admins can save postmark mail settings', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->put(route('platform.mail.update'), [
            'mailer' => MailDriver::Postmark->value,
            'delivery' => MailDelivery::Queue->value,
            'from_address' => 'mail@example.com',
            'from_name' => 'Example SaaS',
            'postmark_token' => 'postmark-server-token',
            'postmark_message_stream' => 'outbound',
        ])
        ->assertRedirect(route('platform.mail.edit'));

    $settings = MailSetting::query()->first();

    expect($settings)->not->toBeNull()
        ->and($settings->mailer)->toBe(MailDriver::Postmark)
        ->and($settings->delivery)->toBe(MailDelivery::Queue)
        ->and($settings->postmark_token)->toBe('postmark-server-token');

    $this->assertDatabaseMissing('mail_settings', [
        'postmark_token' => 'postmark-server-token',
    ]);

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $admin->id,
        'action' => 'platform.mail.settings.updated',
    ]);
});

test('blank postmark token keeps the saved secret', function () {
    $admin = User::factory()->platformAdmin()->create();
    MailSetting::factory()->postmark()->create();

    $this
        ->actingAs($admin)
        ->put(route('platform.mail.update'), [
            'mailer' => MailDriver::Postmark->value,
            'delivery' => MailDelivery::Request->value,
            'from_address' => 'mail@example.com',
            'from_name' => 'Example SaaS',
            'postmark_token' => '',
            'postmark_message_stream' => 'outbound',
        ])
        ->assertRedirect(route('platform.mail.edit'));

    expect(MailSetting::query()->first()?->postmark_token)->toBe('postmark-server-token');
});

test('mail settings require a driver delivery and from address', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.mail.edit'))
        ->put(route('platform.mail.update'), [])
        ->assertRedirect(route('platform.mail.edit'))
        ->assertSessionHasErrors([
            'mailer' => 'Choose a mail driver.',
            'delivery' => 'Choose whether mail is queued or sent on request.',
            'from_address' => 'Enter the from email address.',
            'from_name' => 'Enter the from name.',
        ]);
});

test('postmark settings require a server token', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.mail.edit'))
        ->put(route('platform.mail.update'), [
            'mailer' => MailDriver::Postmark->value,
            'delivery' => MailDelivery::Request->value,
            'from_address' => 'mail@example.com',
            'from_name' => 'Example SaaS',
        ])
        ->assertRedirect(route('platform.mail.edit'))
        ->assertSessionHasErrors([
            'postmark_token' => 'Enter the Postmark server token.',
        ]);
});

test('mailgun settings require a domain username and password', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.mail.edit'))
        ->put(route('platform.mail.update'), [
            'mailer' => MailDriver::Mailgun->value,
            'delivery' => MailDelivery::Request->value,
            'from_address' => 'mail@example.com',
            'from_name' => 'Example SaaS',
        ])
        ->assertRedirect(route('platform.mail.edit'))
        ->assertSessionHasErrors([
            'mailgun_domain' => 'Enter the Mailgun domain.',
            'mailgun_region' => 'Choose the Mailgun region.',
            'mailgun_username' => 'Enter the Mailgun SMTP username.',
            'mailgun_secret' => 'Enter the Mailgun SMTP password.',
        ]);
});

test('smtp settings require a host and port', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.mail.edit'))
        ->put(route('platform.mail.update'), [
            'mailer' => MailDriver::Smtp->value,
            'delivery' => MailDelivery::Request->value,
            'from_address' => 'mail@example.com',
            'from_name' => 'Example SaaS',
        ])
        ->assertRedirect(route('platform.mail.edit'))
        ->assertSessionHasErrors([
            'smtp_host' => 'Enter the SMTP host.',
            'smtp_port' => 'Enter the SMTP port.',
        ]);
});

test('invalid mail driver and from address are rejected', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.mail.edit'))
        ->put(route('platform.mail.update'), [
            'mailer' => 'pigeon',
            'delivery' => 'later',
            'from_address' => 'not-an-email',
            'from_name' => 'Example SaaS',
        ])
        ->assertRedirect(route('platform.mail.edit'))
        ->assertSessionHasErrors([
            'mailer' => 'Choose a supported mail driver.',
            'delivery' => 'Choose whether mail is queued or sent on request.',
            'from_address' => 'Enter a valid from email address.',
        ]);
});

test('saved postmark settings are applied to the mail configuration', function () {
    MailSetting::factory()->postmark()->create([
        'from_address' => 'mail@example.com',
        'from_name' => 'Example SaaS',
    ]);

    app(ApplyMailSettings::class)->apply();

    expect(config('mail.default'))->toBe('postmark')
        ->and(config('mail.from.address'))->toBe('mail@example.com')
        ->and(config('mail.mailers.postmark.host'))->toBe('smtp.postmarkapp.com')
        ->and(config('mail.mailers.postmark.username'))->toBe('postmark-server-token');
});

test('saved mailgun settings are applied to the mail configuration', function () {
    MailSetting::factory()->mailgun()->create([
        'mailgun_region' => 'eu',
    ]);

    app(ApplyMailSettings::class)->apply();

    expect(config('mail.default'))->toBe('mailgun')
        ->and(config('mail.mailers.mailgun.host'))->toBe('smtp.eu.mailgun.org')
        ->and(config('mail.mailers.mailgun.username'))->toBe('postmaster@mg.example.com');
});

test('platform admins can send a test email', function () {
    Mail::fake();

    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->post(route('platform.mail.test'), [
            'recipient' => 'ops@example.com',
        ])
        ->assertRedirect(route('platform.mail.edit'));

    Mail::assertSent(TestMail::class, function (TestMail $mail) {
        return $mail->hasTo('ops@example.com');
    });
});

test('test email requires a valid recipient', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.mail.edit'))
        ->post(route('platform.mail.test'), [
            'recipient' => 'not-an-email',
        ])
        ->assertRedirect(route('platform.mail.edit'))
        ->assertSessionHasErrors([
            'recipient' => 'Enter a valid email address for the test message.',
        ]);
});

test('regular users cannot send a test email', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('platform.mail.test'), [
            'recipient' => 'ops@example.com',
        ])
        ->assertNotFound();
});

test('queued delivery uses the default queue connection', function () {
    config(['queue.default' => 'database']);
    MailSetting::factory()->queued()->create();

    expect(app(MailDeliveryService::class)->connectionForMail(true))->toBe('database');
});

test('on request delivery uses the sync connection', function () {
    MailSetting::factory()->create([
        'delivery' => MailDelivery::Request,
    ]);

    expect(app(MailDeliveryService::class)->connectionForMail(true))->toBe('sync');
});
