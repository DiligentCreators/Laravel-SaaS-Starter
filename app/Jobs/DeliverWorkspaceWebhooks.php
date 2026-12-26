<?php

namespace App\Jobs;

use App\Models\Team;
use App\Webhooks\WebhookDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class DeliverWorkspaceWebhooks implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public int $teamId,
        public string $event,
        public array $payload = [],
    ) {}

    /**
     * Deliver matching workspace webhooks after the originating request finishes.
     */
    public function handle(WebhookDispatcher $dispatcher): void
    {
        $team = Team::query()->find($this->teamId);

        if (! $team instanceof Team) {
            return;
        }

        $dispatcher->dispatchForTeam($team, $this->event, $this->payload);
    }
}
