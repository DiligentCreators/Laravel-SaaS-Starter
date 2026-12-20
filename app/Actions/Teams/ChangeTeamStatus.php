<?php

namespace App\Actions\Teams;

use App\Enums\TenantStatus;
use App\Models\Team;
use Illuminate\Validation\ValidationException;

class ChangeTeamStatus
{
    /**
     * Move a team to a new lifecycle status.
     */
    public function handle(Team $team, TenantStatus $status): Team
    {
        if (! $team->status->canTransitionTo($status)) {
            throw ValidationException::withMessages([
                'status' => __('The team cannot move from :current to :next.', [
                    'current' => $team->status->label(),
                    'next' => $status->label(),
                ]),
            ]);
        }

        $team->forceFill([
            'status' => $status,
        ])->save();

        return $team->refresh();
    }
}
