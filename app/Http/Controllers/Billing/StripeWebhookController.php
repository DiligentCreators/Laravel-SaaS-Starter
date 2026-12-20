<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\WebhookEvent;
use Illuminate\Http\Request;
use Laravel\Cashier\Http\Controllers\WebhookController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class StripeWebhookController extends Controller
{
    /**
     * Verify, record, and process a Stripe webhook once.
     */
    public function __invoke(Request $request, WebhookController $cashierWebhook): Response
    {
        if (blank(config('cashier.webhook.secret'))) {
            throw new AccessDeniedHttpException('Stripe webhook secret is not configured.');
        }

        $payload = $request->json()->all();
        $eventId = is_string($payload['id'] ?? null) ? $payload['id'] : null;
        $type = is_string($payload['type'] ?? null) ? $payload['type'] : 'unknown';

        abort_if($eventId === null, 400, 'The Stripe event id is missing.');

        $event = WebhookEvent::query()->firstOrCreate(
            [
                'provider' => 'stripe',
                'event_id' => $eventId,
            ],
            [
                'type' => $type,
            ],
        );

        if ($event->processed_at !== null) {
            return response('Webhook already processed.', 200);
        }

        $response = $cashierWebhook->handleWebhook($request);

        $event->forceFill([
            'processed_at' => now(),
        ])->save();

        return $response;
    }
}
