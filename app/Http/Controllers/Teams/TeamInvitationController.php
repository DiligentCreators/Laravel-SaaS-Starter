<?php

namespace App\Http\Controllers\Teams;

use App\Audit\AuditLogger;
use App\Entitlements\EntitlementManager;
use App\Enums\TeamRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Teams\CreateTeamInvitationRequest;
use App\Http\Requests\Teams\RespondToTeamInvitationRequest;
use App\Http\Responses\AuthenticatedHomePath;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Notifications\Teams\TeamInvitation as TeamInvitationNotification;
use App\Routing\TenantUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;

class TeamInvitationController extends Controller
{
    /**
     * Store a newly created invitation.
     */
    public function store(CreateTeamInvitationRequest $request, Team $team, EntitlementManager $entitlements, AuditLogger $auditLogger): RedirectResponse
    {
        Gate::authorize('inviteMember', $team);

        abort_unless(
            $entitlements->canAddSeat($team),
            403,
            __('This team has reached its seat limit.'),
        );

        $invitation = $team->invitations()->create([
            'email' => $request->validated('email'),
            'role' => TeamRole::from($request->validated('role')),
            'invited_by' => $request->user()->id,
            'expires_at' => now()->addDays(3),
        ]);

        Notification::route('mail', $invitation->email)
            ->notify(new TeamInvitationNotification($invitation));

        $auditLogger->record($request->user(), $team, 'invitation.created', $invitation);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation sent.')]);

        return to_route('teams.edit', ['team' => $team->slug]);
    }

    /**
     * Cancel the specified invitation.
     */
    public function destroy(Team $team, TeamInvitation $invitation): RedirectResponse
    {
        abort_unless($invitation->team_id === $team->id, 404);

        Gate::authorize('cancelInvitation', $team);

        $invitation->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation cancelled.')]);

        return to_route('teams.edit', ['team' => $team->slug]);
    }

    /**
     * Resend the specified invitation and refresh its expiry.
     */
    public function resend(Request $request, Team $team, TeamInvitation $invitation, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($invitation->team_id === $team->id, 404);

        Gate::authorize('inviteMember', $team);

        abort_if($invitation->isAccepted(), 422, __('This invitation has already been accepted.'));

        $invitation->forceFill([
            'expires_at' => now()->addDays(3),
        ])->save();

        Notification::route('mail', $invitation->email)
            ->notify(new TeamInvitationNotification($invitation));

        $auditLogger->record($request->user(), $team, 'invitation.resent', $invitation);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation resent.')]);

        return to_route('teams.edit', ['team' => $team->slug]);
    }

    /**
     * Accept the invitation.
     */
    public function accept(RespondToTeamInvitationRequest $request, TeamInvitation $invitation): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($user, $invitation) {
            $team = $invitation->team;

            $team->memberships()->firstOrCreate(
                ['user_id' => $user->id],
                ['role' => $invitation->role],
            );

            $defaultBranch = $team->defaultBranch();

            if ($defaultBranch !== null) {
                $defaultBranch->members()->syncWithoutDetaching([
                    $user->id => ['team_id' => $team->id],
                ]);
            }

            $invitation->update(['accepted_at' => now()]);

            $user->switchTeam($team);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation accepted.')]);

        return redirect()->to(app(TenantUrl::class)->dashboard($invitation->team));
    }

    /**
     * Decline the invitation.
     */
    public function decline(RespondToTeamInvitationRequest $request, TeamInvitation $invitation): RedirectResponse
    {
        $invitation->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation declined.')]);

        $team = $request->user()?->currentTeam;

        if ($team instanceof Team) {
            return redirect()->to(app(TenantUrl::class)->dashboard($team));
        }

        return redirect()->to(app(AuthenticatedHomePath::class)($request));
    }
}
