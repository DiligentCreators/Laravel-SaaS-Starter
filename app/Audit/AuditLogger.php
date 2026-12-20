<?php

namespace App\Audit;

use App\Models\AuditLog;
use App\Models\Team;
use App\Models\User;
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
        return AuditLog::query()->create([
            'team_id' => $team?->id,
            'user_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties,
        ]);
    }
}
