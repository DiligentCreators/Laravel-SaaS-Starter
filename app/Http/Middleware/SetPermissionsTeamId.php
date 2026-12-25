<?php

namespace App\Http\Middleware;

use App\Models\Team;
use App\Permissions\WorkspaceRoleManager;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetPermissionsTeamId
{
    public function __construct(
        private TenantContext $tenantContext,
        private WorkspaceRoleManager $roles,
    ) {}

    /**
     * Bind Spatie permissions to the current workspace.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $team = $this->team($request);

        if ($team !== null) {
            $this->roles->ensureForTeam($team);
            setPermissionsTeamId($team->id);

            $user = $request->user();

            if ($user !== null) {
                $membership = $user->teamMemberships()
                    ->where('team_id', $team->id)
                    ->first();

                if ($membership !== null) {
                    $this->roles->syncMembership($membership);
                }

                $user->unsetRelation('roles')->unsetRelation('permissions');
            }
        } else {
            setPermissionsTeamId(null);
        }

        return $next($request);
    }

    /**
     * Reset the permission team so it cannot leak into the next request.
     */
    public function terminate(Request $request, Response $response): void
    {
        setPermissionsTeamId(null);
    }

    /**
     * Resolve the workspace whose permissions should apply.
     */
    private function team(Request $request): ?Team
    {
        if ($this->tenantContext->hasTenant()) {
            return $this->tenantContext->tenant();
        }

        $routeTeam = $request->route('current_team') ?? $request->route('team');

        if ($routeTeam instanceof Team) {
            return $routeTeam;
        }

        return $request->user()?->currentTeam;
    }
}
