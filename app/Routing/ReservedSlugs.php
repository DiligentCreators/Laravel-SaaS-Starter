<?php

namespace App\Routing;

use App\Models\Team;
use Illuminate\Routing\Route as RouteElement;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ReservedSlugs
{
    public function __construct(private CentralPrefix $centralPrefix) {}

    /**
     * Words that can never be used as a tenant slug.
     *
     * @return list<string>
     */
    public function tenantBlocklist(): array
    {
        return array_values(array_unique([
            ...$this->staticReserved(),
            ...$this->routePrefixes(),
            ...$this->centralPrefix->routableOrDefault(),
            't',
            'platform',
        ]));
    }

    /**
     * Words that cannot be used as the Central prefix, excluding tenant collisions.
     *
     * @return list<string>
     */
    public function centralBlocklist(): array
    {
        return array_values(array_unique([
            'api',
            'login',
            'register',
            'logout',
            'password',
            'email',
            'settings',
            'dashboard',
            'workspaces',
            'storage',
            'build',
            'livewire',
            'up',
            'docs',
            'terms',
            'privacy',
            'contact',
            'webhooks',
            'stripe',
            'sanctum',
            'telescope',
            'pulse',
            'horizon',
            'notifications',
            'invitations',
            'impersonation',
            'auth',
            't',
            'www',
            ...$this->routePrefixes(),
        ]));
    }

    /**
     * Determine whether a tenant slug is reserved.
     */
    public function isReservedForTenant(string $slug): bool
    {
        return in_array(strtolower($slug), $this->tenantBlocklist(), true);
    }

    /**
     * Determine whether a Central prefix is reserved by the static blocklist.
     */
    public function isReservedForCentral(string $prefix): bool
    {
        $normalized = strtolower($prefix);

        if ($normalized === 'admin') {
            return $this->tenantSlugExists('admin');
        }

        return in_array($normalized, $this->centralBlocklist(), true);
    }

    /**
     * Determine whether any tenant, including soft-deleted ones, uses the slug.
     */
    public function tenantSlugExists(string $slug, ?int $ignoreId = null): bool
    {
        try {
            if (! Schema::hasTable('teams')) {
                return false;
            }
        } catch (Throwable) {
            return false;
        }

        return Team::withTrashed()
            ->where('slug', strtolower($slug))
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }

    /**
     * First URI segments of registered non-Central routes.
     *
     * @return list<string>
     */
    public function routePrefixes(): array
    {
        $central = $this->centralPrefix->routableOrDefault();

        return array_values(
            collect(Route::getRoutes()->getRoutes())
                ->map(fn (RouteElement $route) => explode('/', $route->uri())[0])
                ->reject(fn (string $segment) => $segment === '' || str_contains($segment, '{'))
                ->reject(fn (string $segment) => in_array($segment, $central, true))
                ->unique()
                ->sort()
                ->values()
                ->all(),
        );
    }

    /**
     * Shared reserved words used by tenant names and generated slugs.
     *
     * @return list<string>
     */
    public function staticReserved(): array
    {
        return [
            '300', '302', '400', '401', '402', '403', '404', '405', '406', '407', '408', '409',
            '410', '411', '412', '413', '414', '415', '416', '417', '418', '419', '420', '421',
            '422', '423', '424', '425', '426', '427', '428', '429', '430', '431', '500', '501',
            '502', '503', '504', '505', '506', '507', '508', '509', '510', '511',
            'about', 'account', 'accounts', 'admin', 'api', 'app', 'apps', 'auth', 'billing', 'branding',
            'branches', 'build', 'cache', 'central', 'contact', 'dashboard', 'docs', 'email',
            'files', 'horizon', 'impersonation', 'invitations', 'invoice', 'invoices', 'jobs',
            'livewire', 'login', 'logout', 'modules', 'notifications', 'password', 'platform', 'privacy',
            'roles',
            'analytics', 'users',
            'pulse', 'register', 'sanctum', 'settings', 'storage', 'stripe', 'support', 't',
            'telescope', 'terms', 'up', 'webhooks', 'workspaces', 'www',
        ];
    }
}
