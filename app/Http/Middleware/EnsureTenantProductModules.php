<?php

namespace App\Http\Middleware;

use App\Support\Product;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantProductModules
{
    /**
     * Recheck module access after authentication and tenant resolution.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();

        if ($route === null) {
            return $next($request);
        }

        foreach ($route->gatherMiddleware() as $middleware) {
            $module = $this->moduleKey($middleware);

            if ($module === null) {
                continue;
            }

            abort_unless(Product::moduleEnabled($module), 404);
        }

        return $next($request);
    }

    /**
     * Extract a module key from a route middleware definition.
     */
    private function moduleKey(mixed $middleware): ?string
    {
        if (! is_string($middleware)) {
            return null;
        }

        if (str_starts_with($middleware, 'module:')) {
            return substr($middleware, strlen('module:'));
        }

        $resolved = EnsureProductModule::class.':';

        if (str_starts_with($middleware, $resolved)) {
            return substr($middleware, strlen($resolved));
        }

        return null;
    }
}
