<?php

namespace App\Http\Middleware;

use App\Domains\TenantHostResolver;
use App\Models\Team;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BindHostTenant
{
    public function __construct(private TenantHostResolver $hostResolver) {}

    /**
     * Bind the tenant resolved from the request host onto slug-less routes.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $team = $this->hostResolver->resolve($request);

        abort_unless($team instanceof Team, 404);

        $route = $request->route();

        if ($route !== null) {
            $parameters = $route->parameters();
            unset($parameters['current_team']);

            foreach (array_keys($route->parameters()) as $name) {
                $route->forgetParameter($name);
            }

            $route->setParameter('current_team', $team);

            foreach ($parameters as $name => $value) {
                $route->setParameter($name, $value);
            }
        }

        return $next($request);
    }
}
