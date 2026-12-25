<?php

use App\Models\User;
use App\Models\WebPushSetting;
use App\Notifications\TestWebPush;
use App\WebPush\ApplyWebPushSettings;
use App\WebPush\VapidKeyGenerator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

test('platform admins can view web push settings', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->followingRedirects()
        ->get(route('platform.web-push.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('platform/settings/index')
            ->where('tab', 'push')
            ->has('push.settings')
            ->missing('push.settings.vapid_private_key')
            ->has('push.settings.vapid_private_key_configured'));
});

test('regular users cannot view web push settings', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->get(route('platform.web-push.edit'))
        ->assertNotFound();
});

test('guests are redirected to login from web push settings', function () {
    $this
        ->get(route('platform.web-push.edit'))
        ->assertRedirect(route('login'));
});

test('platform admins can save web push settings', function () {
    $admin = User::factory()->platformAdmin()->create();
    $keys = app(VapidKeyGenerator::class)->generate();

    $this
        ->actingAs($admin)
        ->put(route('platform.web-push.update'), [
            'enabled' => '1',
            'vapid_public_key' => $keys['publicKey'],
            'vapid_private_key' => $keys['privateKey'],
            'vapid_subject' => 'mailto:ops@example.com',
        ])
        ->assertRedirect(route('platform.web-push.edit'));

    $settings = WebPushSetting::query()->first();

    expect($settings)->not->toBeNull()
        ->and($settings->enabled)->toBeTrue()
        ->and($settings->vapid_public_key)->toBe($keys['publicKey'])
        ->and($settings->vapid_private_key)->toBe($keys['privateKey'])
        ->and($settings->vapid_subject)->toBe('mailto:ops@example.com');

    $this->assertDatabaseMissing('web_push_settings', [
        'vapid_private_key' => $keys['privateKey'],
    ]);

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $admin->id,
        'action' => 'platform.web_push.settings.updated',
    ]);
});

test('regular users cannot update web push settings', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->put(route('platform.web-push.update'), [
            'enabled' => '1',
            'vapid_subject' => 'mailto:ops@example.com',
        ])
        ->assertNotFound();
});

test('blank vapid private key keeps the saved secret', function () {
    $admin = User::factory()->platformAdmin()->create();
    $settings = WebPushSetting::factory()->configured()->create();

    $this
        ->actingAs($admin)
        ->put(route('platform.web-push.update'), [
            'enabled' => '1',
            'vapid_public_key' => $settings->vapid_public_key,
            'vapid_private_key' => '',
            'vapid_subject' => 'mailto:ops@example.com',
        ])
        ->assertRedirect(route('platform.web-push.edit'));

    expect(WebPushSetting::query()->first()?->vapid_private_key)->toBe($settings->vapid_private_key);
});

test('invalid vapid subject is rejected', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.web-push.edit'))
        ->put(route('platform.web-push.update'), [
            'enabled' => '0',
            'vapid_subject' => 'ops@example.com',
        ])
        ->assertRedirect(route('platform.web-push.edit'))
        ->assertSessionHasErrors([
            'vapid_subject' => 'Enter a VAPID subject that starts with mailto: or https://.',
        ]);
});

test('enabling web push requires vapid keys and a subject', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->from(route('platform.web-push.edit'))
        ->put(route('platform.web-push.update'), [
            'enabled' => '1',
        ])
        ->assertRedirect(route('platform.web-push.edit'))
        ->assertSessionHasErrors([
            'vapid_subject' => 'Enter a VAPID subject.',
            'vapid_public_key' => 'Enter the VAPID public key or generate a key pair.',
            'vapid_private_key' => 'Enter the VAPID private key or generate a key pair.',
        ]);
});

test('platform admins can generate vapid keys without exposing the private key', function () {
    $admin = User::factory()->platformAdmin()->create();

    $this
        ->actingAs($admin)
        ->post(route('platform.web-push.keys'))
        ->assertRedirect(route('platform.web-push.edit'));

    $settings = WebPushSetting::query()->first();

    expect($settings)->not->toBeNull()
        ->and($settings->vapid_public_key)->not->toBeEmpty()
        ->and($settings->vapid_private_key)->not->toBeEmpty();

    $this->assertDatabaseMissing('web_push_settings', [
        'vapid_private_key' => $settings->vapid_private_key,
    ]);

    $this
        ->actingAs($admin)
        ->followingRedirects()
        ->get(route('platform.web-push.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('push.settings.vapid_public_key', $settings->vapid_public_key)
            ->where('push.settings.vapid_private_key_configured', true)
            ->missing('push.settings.vapid_private_key'));

    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $admin->id,
        'action' => 'platform.web_push.keys.generated',
    ]);
});

test('regular users cannot generate vapid keys', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('platform.web-push.keys'))
        ->assertNotFound();
});

test('saved web push settings are applied to runtime config', function () {
    $settings = WebPushSetting::factory()->configured()->create();

    app(ApplyWebPushSettings::class)->apply();

    expect(config('webpush.enabled'))->toBeTrue()
        ->and(config('webpush.vapid.public_key'))->toBe($settings->vapid_public_key)
        ->and(config('webpush.vapid.private_key'))->toBe($settings->vapid_private_key)
        ->and(config('webpush.vapid.subject'))->toBe('mailto:ops@example.com');
});

test('test push is rejected when web push is disabled', function () {
    Notification::fake();

    $admin = User::factory()->platformAdmin()->create();
    WebPushSetting::factory()->configured()->create([
        'enabled' => false,
    ]);

    $this
        ->actingAs($admin)
        ->post(route('platform.web-push.test'))
        ->assertRedirect(route('platform.web-push.edit'));

    Notification::assertNothingSent();
});

test('test push is rejected when vapid keys are missing', function () {
    Notification::fake();

    $admin = User::factory()->platformAdmin()->create();
    WebPushSetting::factory()->create([
        'enabled' => true,
    ]);

    $this
        ->actingAs($admin)
        ->post(route('platform.web-push.test'))
        ->assertRedirect(route('platform.web-push.edit'));

    Notification::assertNothingSent();
});

test('disabled web push notifications no-op without sending', function () {
    Http::fake();

    $user = User::factory()->create();
    WebPushSetting::factory()->configured()->create([
        'enabled' => false,
    ]);
    $user->updatePushSubscription(
        'https://push.example.test/subscriptions/disabled',
        'public-key',
        'auth-token',
        'aes128gcm',
    );

    $user->notify(new TestWebPush);

    Http::assertNothingSent();
});

test('test push is throttled', function () {
    $admin = User::factory()->platformAdmin()->create();

    foreach (range(1, 5) as $attempt) {
        $this
            ->actingAs($admin)
            ->post(route('platform.web-push.test'))
            ->assertRedirect(route('platform.web-push.edit'));
    }

    $this
        ->actingAs($admin)
        ->post(route('platform.web-push.test'))
        ->assertTooManyRequests();
});

test('regular users cannot send a test push', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->post(route('platform.web-push.test'))
        ->assertNotFound();
});

test('inertia shares only the public web push state', function () {
    $user = User::factory()->create();
    $settings = WebPushSetting::factory()->configured()->create();

    $this
        ->actingAs($user)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('webPush.enabled', true)
            ->where('webPush.ready', true)
            ->where('webPush.publicKey', $settings->vapid_public_key)
            ->missing('webPush.privateKey'));
});
