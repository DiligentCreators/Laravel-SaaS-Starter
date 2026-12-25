<?php

namespace App\Http\Middleware;

use App\Routing\CentralPrefix;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class SetCentralUrlDefaults
{
    public function __construct(private CentralPrefix $centralPrefix) {}

    /**
     * Keep Wayfinder and route() helpers on the active Central prefix.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        URL::defaults([
            'central_prefix' => $this->centralPrefix->current(),
        ]);

        return $next($request);
    }
}
