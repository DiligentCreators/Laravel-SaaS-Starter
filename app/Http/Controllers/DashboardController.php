<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\TeamInvitation;
use App\Modules\ModuleManager;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ModuleManager $modules, TenantContext $tenantContext): Response
    {
        $email = strtolower($request->user()->email);
        $team = $tenantContext->tenant() ?? $request->user()->currentTeam;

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

        if ($team instanceof Team) {
            foreach ($modules->workspaceModuleState($team) as $module) {
                if ($module['enabled']) {
                    $enabledModules[] = [
                        'key' => $module['key'],
                        'name' => $module['name'],
                        'description' => $module['description'],
                    ];
                }
            }
        }

        return Inertia::render('dashboard', [
            'pendingInvitations' => $pendingInvitations,
            'stats' => [
                'members' => $team instanceof Team ? $team->members()->count() : 0,
                'pendingInvitations' => $team instanceof Team
                    ? $team->invitations()->whereNull('accepted_at')->count()
                    : 0,
                'enabledModules' => count($enabledModules),
            ],
            'enabledModules' => $enabledModules,
        ]);
    }
}
