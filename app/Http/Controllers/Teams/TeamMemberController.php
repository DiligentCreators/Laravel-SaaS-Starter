<?php

namespace App\Http\Controllers\Teams;

use App\Audit\AuditLogger;
use App\Enums\MembershipStatus;
use App\Enums\TeamRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Teams\UpdateTeamMemberRequest;
use App\Models\Team;
use App\Models\User;
use App\Notifications\Teams\MemberSuspended;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class TeamMemberController extends Controller
{
    /**
     * Update the specified team member's role.
     */
    public function update(UpdateTeamMemberRequest $request, Team $team, User $user): RedirectResponse
    {
        Gate::authorize('updateMember', $team);

        $newRole = TeamRole::from($request->validated('role'));

        $team->memberships()
            ->where('user_id', $user->id)
            ->firstOrFail()
            ->update(['role' => $newRole]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member role updated.')]);

        return to_route('teams.edit', ['team' => $team->slug]);
    }

    /**
     * Remove the specified team member.
     */
    public function destroy(Team $team, User $user): RedirectResponse
    {
        Gate::authorize('removeMember', $team);

        abort_if($team->owner()?->is($user), 403, __('The team owner cannot be removed.'));

        $team->memberships()
            ->where('user_id', $user->id)
            ->delete();

        $team->branches()->each(function ($branch) use ($user): void {
            $branch->members()->detach($user->id);
        });

        if ($user->isCurrentTeam($team)) {
            $user->switchTeam($user->personalTeam());
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member removed.')]);

        return to_route('teams.edit', ['team' => $team->slug]);
    }

    /**
     * Suspend the specified team member.
     */
    public function suspend(Request $request, Team $team, User $user, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('updateMember', $team);

        abort_if($team->owner()?->is($user), 403, __('The team owner cannot be suspended.'));

        $membership = $team->memberships()
            ->where('user_id', $user->id)
            ->firstOrFail();

        $membership->update(['status' => MembershipStatus::Suspended]);

        $user->notify(new MemberSuspended($team));
        $auditLogger->record($request->user(), $team, 'member.suspended', $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member suspended.')]);

        return to_route('teams.edit', ['team' => $team->slug]);
    }

    /**
     * Reactivate the specified team member.
     */
    public function reactivate(Team $team, User $user): RedirectResponse
    {
        Gate::authorize('updateMember', $team);

        $membership = $team->memberships()
            ->where('user_id', $user->id)
            ->firstOrFail();

        $membership->update(['status' => MembershipStatus::Active]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member reactivated.')]);

        return to_route('teams.edit', ['team' => $team->slug]);
    }
}
