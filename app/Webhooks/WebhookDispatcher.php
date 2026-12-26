<?php

namespace App\Webhooks;

use App\Models\Team;
use App\Models\WorkspaceWebhook;
use App\Models\WorkspaceWebhookDelivery;
use Illuminate\Support\Facades\Http;
use Throwable;

class WebhookDispatcher
{
    public function __construct(private SafeWebhookUrl $urls) {}

    /**
     * Deliver a signed payload to one workspace endpoint.
     *
     * @param  array<string, mixed>  $payload
     */
    public function send(WorkspaceWebhook $webhook, string $event, array $payload): WorkspaceWebhookDelivery
    {
        $started = hrtime(true);
        $status = 'failed';
        $code = null;
        $error = null;

        $reason = $this->urls->reason($webhook->url, true);

        if ($reason !== null) {
            $error = $reason;
        } else {
            try {
                $body = json_encode([
                    'event' => $event,
                    'created_at' => now()->toIso8601String(),
                    'data' => $payload,
                ], JSON_THROW_ON_ERROR);

                $response = Http::connectTimeout(3)
                    ->timeout(8)
                    ->withOptions(['allow_redirects' => false])
                    ->withHeaders([
                        'Content-Type' => 'application/json',
                        'X-Webhook-Event' => $event,
                        'X-Webhook-Signature' => 'sha256='.hash_hmac('sha256', $body, $webhook->signing_secret),
                    ])
                    ->withBody($body, 'application/json')
                    ->post($webhook->url);

                $code = $response->status();
                $status = $response->successful() ? 'delivered' : 'failed';

                if (! $response->successful()) {
                    $error = 'The endpoint returned HTTP '.$code.'.';
                }

                if ($response->redirect()) {
                    $location = (string) $response->header('Location');
                    $status = 'failed';
                    $error = 'Redirects are not followed for webhook deliveries.';

                    if ($location !== '' && ! $this->urls->allows($location, true)) {
                        $error = 'The endpoint redirected to a blocked host.';
                    }
                }
            } catch (Throwable $exception) {
                report($exception);
                $error = 'The webhook delivery could not be completed.';
            }
        }

        $duration = (int) ((hrtime(true) - $started) / 1_000_000);

        $delivery = WorkspaceWebhookDelivery::query()->create([
            'team_id' => $webhook->team_id,
            'workspace_webhook_id' => $webhook->id,
            'event' => $event,
            'status' => $status,
            'response_code' => $code,
            'duration_ms' => $duration,
            'error' => $error,
        ]);

        $webhook->forceFill([
            'last_delivery_status' => $status,
            'last_delivery_code' => $code,
            'last_delivery_at' => now(),
        ])->save();

        return $delivery;
    }

    /**
     * Send a test event to one endpoint after re-validating the URL.
     */
    public function sendTest(WorkspaceWebhook $webhook): WorkspaceWebhookDelivery
    {
        return $this->send($webhook, 'webhook.test', [
            'webhook_id' => $webhook->id,
            'message' => 'This is a test delivery from workspace settings.',
        ]);
    }

    /**
     * Deliver a workspace event to every matching active endpoint.
     *
     * @param  array<string, mixed>  $payload
     */
    public function dispatchForTeam(Team $team, string $event, array $payload = []): void
    {
        WorkspaceWebhook::query()
            ->where('team_id', $team->id)
            ->where('is_active', true)
            ->get()
            ->filter(fn (WorkspaceWebhook $webhook) => in_array($event, $webhook->events, true) || in_array('*', $webhook->events, true))
            ->each(fn (WorkspaceWebhook $webhook) => $this->send($webhook, $event, $payload));
    }
}
