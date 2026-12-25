<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\TenantDomain;
use App\Models\User;

class TenantDomainPolicy
{
    /**
     * Determine whether the user can manage domains for the team.
     */
    public function viewAny(User $user, Team $team): bool
    {
        return $user->hasWorkspacePermission($team, 'domains.view');
    }

    /**
     * Determine whether the user can create a domain for the team.
     */
    public function create(User $user, Team $team): bool
    {
        return $user->hasWorkspacePermission($team, 'domains.create');
    }

    /**
     * Determine whether the user can verify the domain.
     */
    public function update(User $user, TenantDomain $domain): bool
    {
        return $user->hasWorkspacePermission($domain->team, 'domains.edit');
    }

    /**
     * Determine whether the user can delete the domain.
     */
    public function delete(User $user, TenantDomain $domain): bool
    {
        return $user->hasWorkspacePermission($domain->team, 'domains.delete');
    }
}
