<?php

namespace App\Routing;

use App\Enums\TenantDomainType;
use App\Enums\TenantIdentification;
use App\Models\Team;
use App\Support\Product;
use Illuminate\Support\Facades\URL;

class TenantUrl
{
    /**
     * Build an absolute tenant URL for the active routing mode.
     *
     * @param  array<string, mixed>  $parameters
     */
    public function route(Team $team, string $name, array $parameters = []): string
    {
        $path = $this->pathFor($team, $name, $parameters);

        return $this->to($team, $path);
    }

    /**
     * Build an absolute tenant URL for a path relative to the tenant root.
     */
    public function to(Team $team, string $path = 'dashboard'): string
    {
        $relative = trim($path, '/');
        $mode = Product::identification();
        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https';

        if ($mode === TenantIdentification::Subdomain) {
            return $scheme.'://'.$team->slug.'.'.Product::centralDomain().($relative === '' ? '' : '/'.$relative);
        }

        if ($mode === TenantIdentification::Custom) {
            $hostname = $team->domains()
                ->withoutTenantScope()
                ->where('type', TenantDomainType::Custom)
                ->whereNotNull('verified_at')
                ->value('hostname');

            if (is_string($hostname) && $hostname !== '') {
                return $scheme.'://'.$hostname.($relative === '' ? '' : '/'.$relative);
            }
        }

        if ($mode === TenantIdentification::PathPrefixed) {
            return url('/t/'.$team->slug.($relative === '' ? '' : '/'.$relative));
        }

        return url('/'.$team->slug.($relative === '' ? '' : '/'.$relative));
    }

    /**
     * Resolve the path-mode URI for a named tenant route.
     *
     * @param  array<string, mixed>  $parameters
     */
    public function pathFor(Team $team, string $name, array $parameters = []): string
    {
        URL::defaults(['current_team' => $team->slug, 'team' => $team->slug]);

        $generated = route($name, ['current_team' => $team->slug, ...$parameters], false);
        $prefix = '/'.$team->slug.'/';

        if (str_starts_with($generated, $prefix)) {
            return substr($generated, strlen($prefix));
        }

        if ($generated === '/'.$team->slug) {
            return '';
        }

        return ltrim($generated, '/');
    }

    /**
     * Dashboard URL for the given tenant.
     */
    public function dashboard(Team $team): string
    {
        return $this->to($team, 'dashboard');
    }
}
