<?php

use App\Models\WebhookEvent;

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
