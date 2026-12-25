<?php

use App\Models\ProductSetting;
use App\Models\User;
use App\Models\WebhookEvent;
use Inertia\Testing\AssertableInertia as Assert;

function stripeSignature(string $payload, string $secret = 'whsec_testing_secret'): string
{
    $timestamp = time();
    $signature = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

    return 't='.$timestamp.',v1='.$signature;
}

test('stripe webhooks without a valid signature are rejected', function () {
    $this
        ->postJson(route('stripe.webhook'), [
            'id' => 'evt_unsigned',
            'type' => 'ping',
        ])
        ->assertForbidden();

    $this->assertDatabaseMissing('webhook_events', [
        'event_id' => 'evt_unsigned',
    ]);
});

test('signed stripe webhooks are processed once', function () {
    $payload = json_encode([
        'id' => 'evt_once',
        'type' => 'ping',
        'data' => ['object' => []],
    ], JSON_THROW_ON_ERROR);

    $this
        ->call(
            'POST',
            route('stripe.webhook'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_STRIPE_SIGNATURE' => stripeSignature($payload),
            ],
            $payload,
        )
        ->assertOk();

    $this
        ->call(
            'POST',
            route('stripe.webhook'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_STRIPE_SIGNATURE' => stripeSignature($payload),
            ],
            $payload,
        )
        ->assertOk();

    expect(WebhookEvent::query()->where('event_id', 'evt_once')->count())->toBe(1)
        ->and(WebhookEvent::query()->where('event_id', 'evt_once')->first()?->processed_at)->not->toBeNull();
});

test('webhooks signed with the encrypted database secret are accepted', function () {
    ProductSetting::factory()->create([
        'stripe_webhook_secret' => 'whsec_database_secret',
    ]);

    $payload = json_encode([
        'id' => 'evt_database_secret',
        'type' => 'ping',
        'data' => ['object' => []],
    ], JSON_THROW_ON_ERROR);

    $this
        ->call(
            'POST',
            route('stripe.webhook'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_STRIPE_SIGNATURE' => stripeSignature($payload, 'whsec_database_secret'),
            ],
            $payload,
        )
        ->assertOk();

    $this->assertDatabaseHas('webhook_events', [
        'event_id' => 'evt_database_secret',
    ]);
});

test('webhooks signed with the env secret are rejected when a different database secret is saved', function () {
    ProductSetting::factory()->create([
        'stripe_webhook_secret' => 'whsec_database_secret',
    ]);

    $payload = json_encode([
        'id' => 'evt_env_secret',
        'type' => 'ping',
        'data' => ['object' => []],
    ], JSON_THROW_ON_ERROR);

    $this
        ->call(
            'POST',
            route('stripe.webhook'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_STRIPE_SIGNATURE' => stripeSignature($payload),
            ],
            $payload,
        )
        ->assertForbidden();

    $this->assertDatabaseMissing('webhook_events', [
        'event_id' => 'evt_env_secret',
    ]);
});

test('webhooks fall back to the env secret when no database secret is saved', function () {
    ProductSetting::factory()->create([
        'stripe_webhook_secret' => null,
    ]);

    $payload = json_encode([
        'id' => 'evt_env_fallback',
        'type' => 'ping',
        'data' => ['object' => []],
    ], JSON_THROW_ON_ERROR);

    $this
        ->call(
            'POST',
            route('stripe.webhook'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_STRIPE_SIGNATURE' => stripeSignature($payload),
            ],
            $payload,
        )
        ->assertOk();

    $this->assertDatabaseHas('webhook_events', [
        'event_id' => 'evt_env_fallback',
    ]);
});

test('product settings never return the stripe webhook secret', function () {
    $admin = User::factory()->platformAdmin()->create();
    ProductSetting::factory()->create([
        'stripe_webhook_secret' => 'whsec_hidden_secret',
    ]);

    $this
        ->actingAs($admin)
        ->followingRedirects()
        ->get(route('platform.product.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->missing('product.settings.stripe_webhook_secret')
            ->where('product.settings.stripe_webhook_secret_configured', true));
});
