<?php

namespace App\Http\Middleware;

use App\Models\Team;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantIsActive
{
    public function __construct(private TenantContext $context) {}

    /**
     * Reject tenant routes when the resolved team is not active.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $team = $this->context->tenant() ?? $this->teamFromRoute($request);

        abort_if(
            $team !== null && ! $team->status->allowsTenantAccess(),
            403,
            __('This team is not available.'),
        );

        return $next($request);
    }

    /**
     * Resolve the team identified by the current route.
     */
    private function teamFromRoute(Request $request): ?Team
    {
        $team = $request->route('current_team') ?? $request->route('team');

        return $team instanceof Team ? $team : null;
    }
}
