<?php

namespace App\Domains;

use App\Enums\TenantDomainType;
use App\Enums\TenantIdentification;
use App\Models\Team;
use App\Models\TenantDomain;
use App\Support\Product;
use Illuminate\Http\Request;

class TenantHostResolver
{
    /**
     * Resolve a tenant from the request host when host identification is enabled.
     */
    public function resolve(Request $request): ?Team
    {
        if (! Product::resolvesTenantsFromHost()) {
            return null;
        }

        $host = strtolower($request->getHost());
        $centralDomain = Product::centralDomain();

        if ($this->isCentralHost($host, $centralDomain)) {
            return null;
        }

        if (Product::identification() === TenantIdentification::Custom) {
            $customTeam = $this->teamFromCustomDomain($host);

            if ($customTeam !== null) {
                return $customTeam;
            }
        }

        return $this->teamFromSubdomain($host, $centralDomain);
    }

    /**
     * Determine whether the host is the central application host.
     */
    private function isCentralHost(string $host, string $centralDomain): bool
    {
        return $host === $centralDomain || $host === 'www.'.$centralDomain;
    }

    /**
     * Resolve a verified custom domain.
     */
    private function teamFromCustomDomain(string $host): ?Team
    {
        $domain = TenantDomain::query()
            ->withoutTenantScope()
            ->where('hostname', $host)
            ->where('type', TenantDomainType::Custom)
            ->whereNotNull('verified_at')
            ->first();

        return $domain?->team;
    }

    /**
     * Resolve a tenant from a single-label subdomain of the central domain.
     */
    private function teamFromSubdomain(string $host, string $centralDomain): ?Team
    {
        $suffix = '.'.$centralDomain;

        if (! str_ends_with($host, $suffix)) {
            return null;
        }

        $slug = substr($host, 0, -strlen($suffix));

        if ($slug === '' || str_contains($slug, '.')) {
            return null;
        }

        return Team::query()->where('slug', $slug)->first();
    }
}
