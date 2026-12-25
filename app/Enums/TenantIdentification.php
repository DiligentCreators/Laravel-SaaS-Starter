<?php

namespace App\Enums;

enum TenantIdentification: string
{
    case Path = 'path';
    case PathPrefixed = 'path_prefixed';
    case Subdomain = 'subdomain';
    case Custom = 'custom';

    /**
     * Get the display label for the routing mode.
     */
    public function label(): string
    {
        return match ($this) {
            self::Path => 'Path slug',
            self::PathPrefixed => 'Prefixed path',
            self::Subdomain => 'Subdomain',
            self::Custom => 'Custom domain',
        };
    }

    /**
     * Determine whether tenants are resolved from the path slug.
     */
    public function usesPathSlug(): bool
    {
        return $this === self::Path || $this === self::PathPrefixed || $this === self::Custom;
    }
}
