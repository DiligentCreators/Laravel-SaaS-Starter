<?php

namespace App\Http\Controllers;

use App\Enums\EmailLogStatus;
use App\Enums\TeamRole;
use App\Models\EmailLog;
use App\Models\Membership;
use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use App\Modules\ModuleManager;
use App\Routing\TenantUrl;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ModuleManager $modules, TenantContext $tenantContext, TenantUrl $tenantUrl): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $email = strtolower($user->email);
        $team = $tenantContext->tenant() ?? $user->currentTeam;

        $pendingInvitations = TeamInvitation::withoutTenantScope()
            ->with(['inviter', 'team'])
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNull('accepted_at')
            ->where(fn ($query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>=', now()))
            ->latest()
            ->get()
            ->map(fn (TeamInvitation $invitation) => [
                'code' => $invitation->code,
                'inviterName' => $invitation->inviter->name,
                'team' => [
                    'name' => $invitation->team->name,
                    'slug' => $invitation->team->slug,
                ],
            ]);

        $enabledModules = [];
        $canViewMembers = false;
        $canViewInvitations = false;
        $canViewEmailLogs = false;
        $canInvite = false;
        $teamMembers = [];

        if ($team instanceof Team) {
            $canViewMembers = $user->hasWorkspacePermission($team, 'members.view');
            $canViewInvitations = $user->hasWorkspacePermission($team, 'invitations.view');
            $canViewEmailLogs = $user->hasWorkspacePermission($team, 'email-logs.view');
            $canInvite = $user->hasWorkspacePermission($team, 'invitations.create');

            foreach ($modules->workspaceModuleState($team) as $module) {
                if ($module['enabled']) {
                    $enabledModules[] = [
                        'key' => $module['key'],
                        'name' => $module['name'],
                        'description' => $module['description'],
                        'url' => $this->moduleUrl($tenantUrl, $team, $module['key']),
                    ];
                }
            }

            if ($canViewMembers) {
                $teamMembers = $team->members()
                    ->orderBy('name')
                    ->limit(8)
                    ->get()
                    ->map(function (User $member) {
                        /** @var Membership $membership */
                        $membership = $member->getRelation('pivot');

                        return [
                            'id' => $member->id,
                            'name' => $member->name,
                            'email' => $member->email,
                            'role' => $membership->role->value,
                            'roleLabel' => $membership->role->label(),
                        ];
                    })
                    ->all();
            }
        }

        $emailsSent = null;
        $emailsFailed = null;

        if ($team instanceof Team && $canViewEmailLogs) {
            $since = now()->subDays(7);
            $emailsSent = EmailLog::query()
                ->forTenant($team)
                ->where('created_at', '>=', $since)
                ->where('status', EmailLogStatus::Sent)
                ->count();
            $emailsFailed = EmailLog::query()
                ->forTenant($team)
                ->where('created_at', '>=', $since)
                ->where('status', EmailLogStatus::Failed)
                ->count();
        }

        return Inertia::render('dashboard', [
            'pendingInvitations' => $pendingInvitations,
            'firstName' => Str::of($user->name)->before(' ')->toString() ?: $user->name,
            'canInvite' => $canInvite,
            'stats' => [
                'members' => $team instanceof Team && $canViewMembers ? $team->members()->count() : null,
                'pendingInvitations' => $team instanceof Team && $canViewInvitations
                    ? $team->invitations()->whereNull('accepted_at')->count()
                    : null,
                'enabledModules' => count($enabledModules),
                'emailsSent' => $emailsSent,
                'emailsFailed' => $emailsFailed,
            ],
            'enabledModules' => $enabledModules,
            'teamMembers' => $teamMembers,
            'availableRoles' => TeamRole::assignable(),
        ]);
    }

    /**
     * Resolve an in-app URL for an enabled workspace module.
     */
    private function moduleUrl(TenantUrl $tenantUrl, Team $team, string $key): ?string
    {
        return match ($key) {
            'billing' => $tenantUrl->route($team, 'billing.show'),
            'files' => $tenantUrl->route($team, 'files.index'),
            'branches' => $tenantUrl->route($team, 'branches.index'),
            'support' => $tenantUrl->route($team, 'support.index'),
            'audit' => $tenantUrl->route($team, 'audit.index'),
            'notifications' => route('notifications.index'),
            'api' => route('api-tokens.index'),
            'domains' => $tenantUrl->route($team, 'team-settings.edit'),
            default => null,
        };
    }
}
