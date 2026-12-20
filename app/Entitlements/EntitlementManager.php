<?php

namespace App\Entitlements;

use App\Models\Plan;
use App\Models\Team;

class EntitlementManager
{
    /**
     * Resolve the team's current local plan.
     */
    public function plan(Team $team): ?Plan
    {
        return $team->plan;
    }

    /**
     * Determine whether the team has the given feature.
     */
    public function hasFeature(Team $team, string $feature): bool
    {
        $value = $this->value($team, $feature);

        return $value === 'true' || $value === '1';
    }

    /**
     * Get a numeric limit for the team. Null means unlimited.
     */
    public function limit(Team $team, string $feature): ?int
    {
        $value = $this->value($team, $feature);

        if ($value === null || $value === 'unlimited') {
            return null;
        }

        return (int) $value;
    }

    /**
     * Determine whether the team can add another seat.
     */
    public function canAddSeat(Team $team): bool
    {
        $limit = $this->limit($team, 'seats');

        if ($limit === null) {
            return true;
        }

        return $this->usedSeats($team) < $limit;
    }

    /**
     * Determine whether the team can add another branch.
     */
    public function canAddBranch(Team $team): bool
    {
        $limit = $this->limit($team, 'branches');

        if ($limit === null) {
            return true;
        }

        return $team->branches()->count() < $limit;
    }

    /**
     * Count seats already consumed by members and pending invitations.
     */
    public function usedSeats(Team $team): int
    {
        $pendingInvitations = $team->invitations()
            ->whereNull('accepted_at')
            ->where(function ($query): void {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>=', now());
            })
            ->count();

        return $team->members()->count() + $pendingInvitations;
    }

    /**
     * Read a plan feature value from local state.
     */
    private function value(Team $team, string $feature): ?string
    {
        $plan = $this->plan($team);

        if ($plan === null) {
            return null;
        }

        return $plan->features()
            ->where('feature', $feature)
            ->value('value');
    }
}
