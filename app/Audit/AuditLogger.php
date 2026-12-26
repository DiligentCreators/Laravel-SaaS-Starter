<?php

namespace App\Audit;

use App\Jobs\DeliverWorkspaceWebhooks;
use App\Models\AuditLog;
use App\Models\Team;
use App\Models\User;
use App\Webhooks\WorkspaceWebhookEvents;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    /**
     * Record an append-only audit event.
     *
     * @param  array<string, mixed>  $properties
     */
    public function record(?User $actor, ?Team $team, string $action, ?Model $subject = null, array $properties = []): AuditLog
    {
        $log = AuditLog::query()->create([
            'team_id' => $team?->id,
            'user_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties,
        ]);

        if ($team instanceof Team && in_array($action, app(WorkspaceWebhookEvents::class)->keys(), true)) {
            DeliverWorkspaceWebhooks::dispatch($team->id, $action, [
                'subject_type' => $log->subject_type,
                'subject_id' => $log->subject_id,
                'properties' => $properties,
            ]);
        }

        return $log;
    }
}
