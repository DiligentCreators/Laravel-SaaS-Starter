<?php

namespace App\Support;

use App\Enums\TenantIdentification;
use App\Modules\ModuleManager;
use App\Routing\CentralPrefix;

class Product
{
    /**
     * Determine whether a product module is enabled.
     */
    public static function moduleEnabled(string $module): bool
    {
        return app(ModuleManager::class)->enabled($module);
    }

    /**
     * Get the enabled state of every product module.
     *
     * @return array<string, bool>
     */
    public static function modules(): array
    {
        return app(ModuleManager::class)->effectiveModules();
    }

    /**
     * Get the configured tenant identification mode.
     */
    public static function identification(): TenantIdentification
    {
        return TenantIdentification::tryFrom((string) config('product.identification'))
            ?? TenantIdentification::Path;
    }

    /**
     * Get the central application domain used for subdomain tenants.
     */
    public static function centralDomain(): string
    {
        return strtolower((string) config('product.central_domain'));
    }

    /**
     * Determine whether host-based tenant resolution should run.
     */
    public static function resolvesTenantsFromHost(): bool
    {
        $identification = self::identification();

        if ($identification === TenantIdentification::Subdomain) {
            return true;
        }

        return app(ModuleManager::class)->globallyEnabled('domains')
            && $identification === TenantIdentification::Custom;
    }

    /**
     * Get the social providers that are enabled and configured.
     *
     * @return list<string>
     */
    public static function socialProviders(): array
    {
        if (! app(ModuleManager::class)->globallyEnabled('socialite')) {
            return [];
        }

        return array_values(collect(['google', 'github'])
            ->filter(function (string $provider): bool {
                return filled(config('services.'.$provider.'.client_id'))
                    && filled(config('services.'.$provider.'.client_secret'))
                    && filled(config('services.'.$provider.'.redirect'));
            })
            ->all());
    }

    /**
     * Get the Inertia payload shared with the frontend.
     *
     * @return array{name: string, vendor: string, identification: string, centralDomain: string, centralPrefix: string, centralUrl: string, modules: array<string, bool>, socialProviders: list<string>}
     */
    public static function shared(): array
    {
        $prefix = app(CentralPrefix::class)->current();

        return [
            'name' => (string) config('product.name'),
            'vendor' => (string) config('product.vendor'),
            'identification' => self::identification()->value,
            'centralDomain' => self::centralDomain(),
            'centralPrefix' => $prefix,
            'centralUrl' => url('/'.$prefix),
            'modules' => self::modules(),
            'socialProviders' => self::socialProviders(),
        ];
    }
}
