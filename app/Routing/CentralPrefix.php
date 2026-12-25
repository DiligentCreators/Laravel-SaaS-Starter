<?php

namespace App\Routing;

use App\Product\ProductSettings;
use Illuminate\Support\Facades\Schema;
use Throwable;

class CentralPrefix
{
    public const DEFAULT = 'platform';

    public const ROUTE_PATTERN = '[a-z0-9-]{3,32}';

    public function __construct(private ProductSettings $productSettings) {}

    /**
     * Get the active Central URL prefix.
     */
    public function current(): string
    {
        $configured = config('product.central_prefix');

        if (is_string($configured) && $configured !== '') {
            return strtolower($configured);
        }

        $settings = $this->productSettings->current();
        $stored = $settings?->central_prefix;

        if (is_string($stored) && $stored !== '') {
            return strtolower($stored);
        }

        return self::DEFAULT;
    }

    /**
     * Previously used Central prefixes that still redirect.
     *
     * @return list<string>
     */
    public function previous(): array
    {
        $configured = config('product.previous_central_prefixes', []);

        if (is_array($configured) && $configured !== []) {
            return array_values(array_filter(
                array_map(fn (mixed $prefix): string => strtolower((string) $prefix), $configured),
                fn (string $prefix): bool => $prefix !== '' && $prefix !== $this->current(),
            ));
        }

        $settings = $this->productSettings->current();
        $stored = $settings?->previous_central_prefixes;

        if (! is_array($stored)) {
            return [];
        }

        return array_values(array_filter(
            array_map(fn (mixed $prefix): string => strtolower((string) $prefix), $stored),
            fn (string $prefix): bool => $prefix !== '' && $prefix !== $this->current(),
        ));
    }

    /**
     * Prefixes that may match the Central route parameter.
     *
     * @return list<string>
     */
    public function routable(): array
    {
        return array_values(array_unique([$this->current(), ...$this->previous()]));
    }

    /**
     * Determine whether the given value is the active prefix.
     */
    public function isCurrent(string $prefix): bool
    {
        return strtolower($prefix) === $this->current();
    }

    /**
     * Determine whether the given value is a previously used prefix.
     */
    public function isPrevious(string $prefix): bool
    {
        return in_array(strtolower($prefix), $this->previous(), true);
    }

    /**
     * Static route constraint that survives route caching.
     *
     * EnsureCentralPrefix decides whether the matched segment is the current
     * prefix, a previous prefix, or not Central.
     */
    public function routePattern(): string
    {
        return self::ROUTE_PATTERN;
    }

    /**
     * Read prefixes without requiring a fully booted settings cache.
     *
     * @return list<string>
     */
    public function routableOrDefault(): array
    {
        try {
            if (! Schema::hasTable('product_settings')) {
                return [self::DEFAULT];
            }
        } catch (Throwable) {
            return [self::DEFAULT];
        }

        $prefixes = $this->routable();

        return $prefixes === [] ? [self::DEFAULT] : $prefixes;
    }
}
