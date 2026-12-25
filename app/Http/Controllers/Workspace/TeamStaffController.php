<?php

namespace App\Http\Controllers\Workspace;

use App\Enums\TeamRole;
use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TeamStaffController extends Controller
{
    /**
     * Show workspace members and invitations.
     */
    public function index(Request $request, Team $current_team): Response
    {
        Gate::authorize('view', $current_team);

        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $canViewMembers = $user->hasWorkspacePermission($current_team, 'members.view');
        $canViewInvitations = $user->hasWorkspacePermission($current_team, 'invitations.view')
            || $user->hasWorkspacePermission($current_team, 'invitations.create')
            || $user->hasWorkspacePermission($current_team, 'invitations.delete');

        abort_unless($canViewMembers || $canViewInvitations, 403);

        $tab = in_array($request->string('tab')->toString(), ['members', 'invitations'], true)
            ? $request->string('tab')->toString()
            : 'members';

        if ($tab === 'members' && ! $canViewMembers) {
            $tab = 'invitations';
        }

        if ($tab === 'invitations' && ! $canViewInvitations) {
            $tab = 'members';
        }

        return Inertia::render('team/index', [
            'tab' => $tab,
            'team' => [
                'id' => $current_team->id,
                'name' => $current_team->name,
                'slug' => $current_team->slug,
                'isPersonal' => $current_team->is_personal,
            ],
            'members' => $canViewMembers
                ? $current_team->members()->get()->map(function (User $member) {
                    /** @var Membership $membership */
                    $membership = $member->getRelation('pivot');

                    return [
                        'id' => $member->id,
                        'name' => $member->name,
                        'email' => $member->email,
                        'avatar' => $member->getAttribute('avatar'),
                        'role' => $membership->role->value,
                        'role_label' => $membership->role->label(),
                        'status' => $membership->status->value,
                        'status_label' => $membership->status->label(),
                    ];
                })
                : [],
            'invitations' => $canViewInvitations
                ? $current_team->invitations()
                    ->whereNull('accepted_at')
                    ->get()
                    ->map(fn ($invitation) => [
                        'code' => $invitation->code,
                        'email' => $invitation->email,
                        'role' => $invitation->role->value,
                        'role_label' => $invitation->role->label(),
                        'created_at' => $invitation->created_at->toISOString(),
                    ])
                : [],
            'permissions' => $user->toTeamPermissions($current_team),
            'availableRoles' => TeamRole::assignable(),
        ]);
    }
}
