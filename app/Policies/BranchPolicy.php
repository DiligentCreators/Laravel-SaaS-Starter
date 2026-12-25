<?php

namespace App\Policies;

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
        return $user->belongsToTeam($team) && $user->hasWorkspacePermission($team, 'branches.view');
    }

    /**
     * Determine whether the user can view the branch.
     */
    public function view(User $user, Branch $branch): bool
    {
        if (! $user->belongsToTeam($branch->team) || ! $user->hasWorkspacePermission($branch->team, 'branches.view')) {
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
        return $user->hasWorkspacePermission($team, 'branches.create');
    }

    /**
     * Determine whether the user can update the branch.
     */
    public function update(User $user, Branch $branch): bool
    {
        return $user->hasWorkspacePermission($branch->team, 'branches.edit');
    }

    /**
     * Determine whether the user can delete the branch.
     */
    public function delete(User $user, Branch $branch): bool
    {
        return ! $branch->is_default && $user->hasWorkspacePermission($branch->team, 'branches.delete');
    }

    /**
     * Determine whether the user can assign members to the branch.
     */
    public function assignMember(User $user, Branch $branch): bool
    {
        return $user->hasWorkspacePermission($branch->team, 'branches.assign');
    }

    /**
     * Determine whether the user can manage every branch on the team.
     */
    private function managesBranches(User $user, Team $team): bool
    {
        return $user->hasWorkspacePermission($team, 'branches.edit')
            || $user->hasWorkspacePermission($team, 'branches.create');
    }
}
