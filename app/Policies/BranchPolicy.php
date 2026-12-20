<?php

namespace App\Policies;

use App\Enums\TeamRole;
use App\Models\Branch;
use App\Models\Team;
use App\Models\User;

class BranchPolicy
{
    /**
     * Determine whether the user can view any branches for the current team.
     */
    public function viewAny(User $user, Team $team): bool
    {
        return $user->belongsToTeam($team);
    }

    /**
     * Determine whether the user can view the branch.
     */
    public function view(User $user, Branch $branch): bool
    {
        if (! $user->belongsToTeam($branch->team)) {
            return false;
        }

        if ($this->managesBranches($user, $branch->team)) {
            return true;
        }

        return $branch->members()->where('users.id', $user->id)->exists();
    }

    /**
     * Determine whether the user can create branches.
     */
    public function create(User $user, Team $team): bool
    {
        return $this->managesBranches($user, $team);
    }

    /**
     * Determine whether the user can update the branch.
     */
    public function update(User $user, Branch $branch): bool
    {
        return $this->managesBranches($user, $branch->team);
    }

    /**
     * Determine whether the user can delete the branch.
     */
    public function delete(User $user, Branch $branch): bool
    {
        return ! $branch->is_default && $this->managesBranches($user, $branch->team);
    }

    /**
     * Determine whether the user can assign members to the branch.
     */
    public function assignMember(User $user, Branch $branch): bool
    {
        return $this->managesBranches($user, $branch->team);
    }

    /**
     * Determine whether the user can manage every branch on the team.
     */
    private function managesBranches(User $user, Team $team): bool
    {
        $role = $user->teamRole($team);

        return $role !== null && $role->isAtLeast(TeamRole::Admin);
    }
}
