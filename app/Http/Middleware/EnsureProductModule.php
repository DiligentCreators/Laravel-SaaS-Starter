<?php

namespace App\Http\Middleware;

use App\Support\Product;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProductModule
{
    /**
     * Reject the request when the named product module is disabled.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $module): Response
    {
        abort_unless(Product::moduleEnabled($module), 404);

        return $next($request);
    }
}
