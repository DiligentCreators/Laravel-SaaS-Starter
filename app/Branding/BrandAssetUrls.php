<?php

namespace App\Branding;

use App\Models\Team;
use App\Product\ProductSettings;

class BrandAssetUrls
{
    public function __construct(
        private ProductSettings $productSettings,
        private BrandAssets $assets,
    ) {}

    /**
     * Shared Central branding URLs for Inertia and Blade.
     *
     * @return array{logoUrl: string|null, logoDarkUrl: string|null, faviconUrl: string}
     */
    public function shared(): array
    {
        $settings = $this->productSettings->current();

        return [
            'logoUrl' => $this->centralUrl($settings?->logo_light_path, 'logo-light'),
            'logoDarkUrl' => $this->centralUrl($settings?->logo_dark_path, 'logo-dark'),
            'faviconUrl' => $this->centralUrl($settings?->favicon_path, 'favicon') ?? '/favicon.svg',
        ];
    }

    /**
     * Public URL for a workspace logo, if one is stored.
     */
    public function workspaceLogoUrl(?Team $team): ?string
    {
        if ($team === null || ! $this->assets->isSafePath($team->logo_path)) {
            return null;
        }

        return route('branding.workspace', ['team' => $team->id]);
    }

    /**
     * Favicon href for the HTML document.
     */
    public function faviconHref(): string
    {
        return $this->shared()['faviconUrl'];
    }

    /**
     * Build a Central branding URL when a stored path exists.
     */
    private function centralUrl(?string $path, string $asset): ?string
    {
        if (! $this->assets->isSafePath($path)) {
            return null;
        }

        return route('branding.central', ['asset' => $asset]);
    }
}
