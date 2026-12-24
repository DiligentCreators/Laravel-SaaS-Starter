<?php

namespace App\Policies;

use App\Enums\EmailLogOrigin;
use App\Enums\TeamRole;
use App\Models\EmailLog;
use App\Models\Team;
use App\Models\User;

class EmailLogPolicy
{
    /**
     * Determine whether the user can view Central email logs.
     */
    public function viewCentral(User $user): bool
    {
        return $user->isPlatformAdmin();
    }

    /**
     * Determine whether the user can view email logs for the given tenant.
     */
    public function viewAny(User $user, Team $team): bool
    {
        return $user->teamRole($team)?->isAtLeast(TeamRole::Admin) ?? false;
    }

    /**
     * Determine whether the user can view the given email log.
     */
    public function view(User $user, EmailLog $emailLog, ?Team $team = null): bool
    {
        return match ($emailLog->origin) {
            EmailLogOrigin::Central => $team === null && $user->isPlatformAdmin() && $emailLog->team_id === null,
            EmailLogOrigin::Tenant => $team !== null
                && $emailLog->team_id === $team->id
                && ($user->teamRole($team)?->isAtLeast(TeamRole::Admin) ?? false),
        };
    }
}
