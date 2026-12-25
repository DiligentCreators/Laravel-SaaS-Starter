<?php

namespace App\Routing;

use App\Domains\TenantHostResolver;
use App\Models\Team;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Http\Request;
use Illuminate\Routing\Pipeline;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Symfony\Component\HttpFoundation\Response;

class DispatchNonCentralRoute
{
    public function __construct(
        private TenantContext $tenantContext,
        private TenantHostResolver $hostResolver,
    ) {}

    /**
     * Serve the non-Central route that would have matched this request.
     */
    public function handle(Request $request): Response
    {
        $route = $this->match($request);

        $route->bind($request);
        $request->setRouteResolver(fn (): Route => $route);

        app('router')->substituteImplicitBindings($route);

        $team = $route->parameter('current_team');

        if ($team instanceof Team) {
            $this->tenantContext->set($team);
        }

        return (new Pipeline(app()))
            ->send($request)
            ->through($this->dispatchMiddleware($route))
            ->then(fn (Request $request): Response => $this->toResponse($route->run(), $request));
    }

    /**
     * Re-match the request against every registered route except Central.
     */
    private function match(Request $request): Route
    {
        $routes = new RouteCollection;
        $hostResolved = $this->hostResolver->resolve($request) instanceof Team;

        foreach (RouteFacade::getRoutes()->getRoutes() as $route) {
            if ($this->isCentralRoute($route)) {
                continue;
            }

            if (! $hostResolved && $this->isHostRoute($route)) {
                continue;
            }

            $routes->add($route);
        }

        return $routes->match($request);
    }

    /**
     * Determine whether the route belongs to the Central prefix group.
     */
    private function isCentralRoute(Route $route): bool
    {
        $name = (string) $route->getName();

        return str_starts_with($name, 'platform.')
            || in_array('central_prefix', $route->parameterNames(), true);
    }

    /**
     * Determine whether the route is a slug-less host tenant route.
     */
    private function isHostRoute(Route $route): bool
    {
        return str_starts_with((string) $route->getName(), 'host.');
    }

    /**
     * Re-run the matched route middleware without restarting the session.
     *
     * @return list<string>
     */
    private function dispatchMiddleware(Route $route): array
    {
        $skip = [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            ShareErrorsFromSession::class,
        ];

        return array_values(array_filter(
            app('router')->gatherRouteMiddleware($route),
            function (string $middleware) use ($skip): bool {
                $name = explode(':', $middleware, 2)[0];

                return ! in_array($name, $skip, true);
            },
        ));
    }

    /**
     * Normalize a route action result to an HTTP response.
     */
    private function toResponse(mixed $result, Request $request): Response
    {
        if ($result instanceof Responsable) {
            $result = $result->toResponse($request);
        }

        if ($result instanceof Response) {
            return $result;
        }

        return response($result);
    }
}
