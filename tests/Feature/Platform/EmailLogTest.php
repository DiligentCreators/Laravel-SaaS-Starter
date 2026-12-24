<?php

use App\Enums\EmailLogOrigin;
use App\Enums\EmailLogStatus;
use App\Mail\TestMail;
use App\Models\EmailLog;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

test('sending mail writes an email log', function () {
    Mail::to('ops@example.com')->send(new TestMail);

    $log = EmailLog::query()->first();

    expect($log)->not->toBeNull()
        ->and($log->status)->toBe(EmailLogStatus::Sent)
        ->and($log->origin)->toBe(EmailLogOrigin::Central)
        ->and($log->team_id)->toBeNull()
        ->and($log->subject)->toBe('Mail settings test')
        ->and($log->to[0]['address'])->toBe('ops@example.com')
        ->and($log->html_body)->toContain('test email');
});

test('platform admins can view email logs', function () {
    $admin = User::factory()->platformAdmin()->create();
    $log = EmailLog::factory()->create([
        'subject' => 'Welcome aboard',
        'to' => [
            ['address' => 'member@example.com', 'name' => 'Member'],
        ],
    ]);

    $this
        ->actingAs($admin)
        ->get(route('platform.email-logs.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/email-logs/index')
            ->has('logs.data', 1)
            ->where('logs.data.0.subject', 'Welcome aboard')
            ->missing('logs.data.0.htmlBody'));

    $this
        ->actingAs($admin)
        ->get(route('platform.email-logs.show', $log))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/email-logs/show')
            ->where('log.subject', 'Welcome aboard')
            ->where('log.to.0.address', 'member@example.com'));
});

test('regular users cannot view email logs', function () {
    $user = User::factory()->create();
    $log = EmailLog::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('platform.email-logs.index'))
        ->assertForbidden();

    $this
        ->actingAs($user)
        ->get(route('platform.email-logs.show', $log))
        ->assertForbidden();
});

test('guests are redirected to login from email logs', function () {
    $this
        ->get(route('platform.email-logs.index'))
        ->assertRedirect(route('login'));
});

test('email logs can be filtered by status and search', function () {
    $admin = User::factory()->platformAdmin()->create();

    EmailLog::factory()->create([
        'status' => EmailLogStatus::Sent,
        'subject' => 'Visible welcome',
        'to' => [
            ['address' => 'visible@example.com', 'name' => null],
        ],
    ]);

    EmailLog::factory()->create([
        'status' => EmailLogStatus::Failed,
        'subject' => 'Hidden failure',
        'to' => [
            ['address' => 'hidden@example.com', 'name' => null],
        ],
    ]);

    $this
        ->actingAs($admin)
        ->get(route('platform.email-logs.index', [
            'status' => EmailLogStatus::Sent->value,
            'search' => 'visible@example.com',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.subject', 'Visible welcome'));
});

test('email log filters reject an unknown status', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->get(route('platform.email-logs.index', [
            'status' => 'dropped',
        ]))
        ->assertSessionHasErrors('status');
});
