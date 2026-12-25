<?php

namespace App\Http\Middleware;

use App\Routing\CentralPrefix;
use App\Routing\DispatchNonCentralRoute;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCentralPrefix
{
    public function __construct(
        private CentralPrefix $centralPrefix,
        private DispatchNonCentralRoute $dispatchNonCentralRoute,
    ) {}

    /**
     * Serve the current Central prefix and redirect previously used prefixes.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $prefix = strtolower((string) $request->route('central_prefix', ''));

        if ($this->centralPrefix->isCurrent($prefix)) {
            $request->route()?->forgetParameter('central_prefix');

            return $next($request);
        }

        if ($this->centralPrefix->isPrevious($prefix)) {
            abort_unless($request->user()?->isPlatformAdmin(), 404);

            $target = '/'.$this->centralPrefix->current().substr($request->getRequestUri(), strlen('/'.$prefix));

            return redirect()->to($target, 302);
        }

        return $this->dispatchNonCentralRoute->handle($request);
    }
}
