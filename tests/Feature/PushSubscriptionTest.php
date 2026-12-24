<?php

use App\Models\User;
use App\Models\WebPushSetting;
use NotificationChannels\WebPush\PushSubscription;

test('authenticated users can store a push subscription', function () {
    $user = User::factory()->create();
    WebPushSetting::factory()->configured()->create();

    $this
        ->actingAs($user)
        ->post(route('push-subscriptions.store'), [
            'endpoint' => 'https://push.example.test/subscriptions/user-1',
            'keys' => [
                'p256dh' => 'public-key',
                'auth' => 'auth-token',
            ],
            'contentEncoding' => 'aes128gcm',
            'user_id' => 999,
        ])
        ->assertRedirect();

    $subscription = PushSubscription::query()->first();

    expect($subscription)->not->toBeNull()
        ->and($subscription->endpoint)->toBe('https://push.example.test/subscriptions/user-1')
        ->and((int) $subscription->subscribable_id)->toBe($user->id)
        ->and($subscription->subscribable_type)->toBe($user->getMorphClass());
});

test('authenticated users can delete their own push subscription', function () {
    $user = User::factory()->create();
    WebPushSetting::factory()->configured()->create();
    $user->updatePushSubscription(
        'https://push.example.test/subscriptions/user-1',
        'public-key',
        'auth-token',
        'aes128gcm',
    );

    $this
        ->actingAs($user)
        ->delete(route('push-subscriptions.destroy'), [
            'endpoint' => 'https://push.example.test/subscriptions/user-1',
        ])
        ->assertRedirect();

    expect($user->fresh()->pushSubscriptions)->toHaveCount(0);
});

test('users cannot delete another users push subscription', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    WebPushSetting::factory()->configured()->create();
    $owner->updatePushSubscription(
        'https://push.example.test/subscriptions/owner',
        'public-key',
        'auth-token',
        'aes128gcm',
    );

    $this
        ->actingAs($other)
        ->delete(route('push-subscriptions.destroy'), [
            'endpoint' => 'https://push.example.test/subscriptions/owner',
        ])
        ->assertRedirect();

    expect($owner->fresh()->pushSubscriptions)->toHaveCount(1)
        ->and($other->fresh()->pushSubscriptions)->toHaveCount(0);
});

test('guests cannot store a push subscription', function () {
    WebPushSetting::factory()->configured()->create();

    $this
        ->post(route('push-subscriptions.store'), [
            'endpoint' => 'https://push.example.test/subscriptions/guest',
            'keys' => [
                'p256dh' => 'public-key',
                'auth' => 'auth-token',
            ],
        ])
        ->assertRedirect(route('login'));
});

test('subscriptions are rejected when web push is disabled', function () {
    $user = User::factory()->create();
    WebPushSetting::factory()->configured()->create([
        'enabled' => false,
    ]);

    $this
        ->actingAs($user)
        ->post(route('push-subscriptions.store'), [
            'endpoint' => 'https://push.example.test/subscriptions/disabled',
            'keys' => [
                'p256dh' => 'public-key',
                'auth' => 'auth-token',
            ],
        ])
        ->assertForbidden();

    expect(PushSubscription::query()->count())->toBe(0);
});

test('subscription store requires an endpoint and keys', function () {
    $user = User::factory()->create();
    WebPushSetting::factory()->configured()->create();

    $this
        ->actingAs($user)
        ->from(route('notifications.index'))
        ->post(route('push-subscriptions.store'), [])
        ->assertRedirect(route('notifications.index'))
        ->assertSessionHasErrors([
            'endpoint' => 'The push subscription endpoint is missing.',
            'keys.p256dh' => 'The push subscription public key is missing.',
            'keys.auth' => 'The push subscription auth token is missing.',
        ]);
});
