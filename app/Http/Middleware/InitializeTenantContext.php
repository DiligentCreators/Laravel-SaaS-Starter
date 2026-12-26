<?php

namespace App\Http\Middleware;

use App\Domains\TenantHostResolver;
use App\Mail\AuthMail;
use App\Models\Team;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InitializeTenantContext
{
    public function __construct(
        private TenantContext $context,
        private TenantHostResolver $hostResolver,
        private AuthMail $authMail,
    ) {}

    /**
     * Resolve the tenant from the route or host and require isolation.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->context->clear();

        $routeTeam = $this->teamFromRoute($request);
        $hostTeam = $this->hostResolver->resolve($request);

        if ($routeTeam !== null && $hostTeam !== null && $routeTeam->isNot($hostTeam)) {
            abort(404);
        }

        $team = $routeTeam ?? $hostTeam;
        $authRequest = $this->authMail->isAuthRequest($request);

        if ($team !== null && ! $authRequest) {
            $this->context->set($team);

            if (filled($team->locale)) {
                app()->setLocale($team->locale);
            }
        } elseif ($this->routeHasTeamParameter($request) && ! $authRequest) {
            $this->context->requireIsolation();
        }

        return $next($request);
    }

    /**
     * Clear tenant state after the response so it cannot leak into the next request.
     */
    public function terminate(Request $request, Response $response): void
    {
        $this->context->clear();

        if (function_exists('setPermissionsTeamId')) {
            setPermissionsTeamId(null);
        }
    }

    /**
     * Determine whether the matched route includes a team parameter.
     */
    private function routeHasTeamParameter(Request $request): bool
    {
        $route = $request->route();

        if ($route === null) {
            return false;
        }

        return $route->hasParameter('current_team') || $route->hasParameter('team');
    }

    /**
     * Resolve the team identified by the current route.
     */
    private function teamFromRoute(Request $request): ?Team
    {
        $team = $request->route('current_team') ?? $request->route('team');

        if ($team instanceof Team) {
            $team->refresh();

            return $team;
        }

        if (! is_string($team) || $team === '') {
            return null;
        }

        return Team::query()->where('slug', $team)->first();
    }
}
