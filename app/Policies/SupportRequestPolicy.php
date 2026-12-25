<?php

namespace App\Policies;

use App\Models\SupportRequest;
use App\Models\Team;
use App\Models\User;

class SupportRequestPolicy
{
    /**
     * Determine whether the user can view support requests for the team.
     */
    public function viewAny(User $user, Team $team): bool
    {
        return $user->hasWorkspacePermission($team, 'support.view');
    }

    /**
     * Determine whether the user can create a support request for the team.
     */
    public function create(User $user, Team $team): bool
    {
        return $user->hasWorkspacePermission($team, 'support.create');
    }

    /**
     * Determine whether the user can view the support request.
     */
    public function view(User $user, SupportRequest $supportRequest): bool
    {
        return $user->hasWorkspacePermission($supportRequest->team, 'support.view');
    }
}
