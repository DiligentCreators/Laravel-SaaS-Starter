<?php

namespace App\Http\Middleware;

use App\Enums\TenantIdentification;
use App\Models\Team;
use App\Models\User;
use App\Routing\ReservedSlugs;
use App\Routing\TenantUrl;
use App\Support\Product;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectCanonicalTenantUrl
{
    public function __construct(
        private TenantUrl $tenantUrl,
        private ReservedSlugs $reservedSlugs,
    ) {}

    /**
     * Redirect unambiguous legacy tenant URLs to the active routing mode.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET')) {
            return $next($request);
        }

        $mode = Product::identification();

        if ($mode === TenantIdentification::Path || $mode === TenantIdentification::Custom) {
            return $next($request);
        }

        $segments = $request->segments();

        if ($segments === []) {
            return $next($request);
        }

        if ($mode === TenantIdentification::PathPrefixed && ($segments[0] ?? null) !== 't') {
            $slug = $segments[0];

            if ($this->reservedSlugs->isReservedForTenant($slug) && ! $this->reservedSlugs->tenantSlugExists($slug)) {
                return $next($request);
            }

            $team = Team::query()->where('slug', $slug)->first();

            if ($team === null || ! $this->authenticatedMember($request, $team)) {
                return $next($request);
            }

            $remainder = implode('/', array_slice($segments, 1));
            $target = $this->tenantUrl->to($team, $remainder === '' ? 'dashboard' : $remainder);

            if ($request->getQueryString()) {
                $target .= '?'.$request->getQueryString();
            }

            return redirect()->to($target, 301);
        }

        if ($mode === TenantIdentification::Subdomain && $this->isCentralHost($request)) {
            $slug = $segments[0] === 't' ? ($segments[1] ?? '') : $segments[0];
            $team = $slug !== '' ? Team::query()->where('slug', $slug)->first() : null;

            if ($team === null || ! $this->authenticatedMember($request, $team)) {
                return $next($request);
            }

            $offset = $segments[0] === 't' ? 2 : 1;
            $remainder = implode('/', array_slice($segments, $offset));
            $target = $this->tenantUrl->to($team, $remainder === '' ? 'dashboard' : $remainder);

            if ($request->getQueryString()) {
                $target .= '?'.$request->getQueryString();
            }

            return redirect()->to($target, 301);
        }

        return $next($request);
    }

    /**
     * Determine whether the signed-in user belongs to the workspace.
     */
    private function authenticatedMember(Request $request, Team $team): bool
    {
        $user = $request->user();

        return $user instanceof User && $user->belongsToTeam($team);
    }

    /**
     * Determine whether the request is on the central application host.
     */
    private function isCentralHost(Request $request): bool
    {
        $host = strtolower($request->getHost());
        $central = Product::centralDomain();

        return $host === $central || $host === 'www.'.$central || $host === 'localhost';
    }
}
