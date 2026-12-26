<?php

namespace App\Http\Controllers\Branding;

use App\Branding\BrandAssets;
use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Product\ProductSettings;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BrandAssetController extends Controller
{
    public function __construct(
        private ProductSettings $productSettings,
        private BrandAssets $assets,
    ) {}

    /**
     * Serve a Central logo or favicon.
     */
    public function central(string $asset): StreamedResponse
    {
        $settings = $this->productSettings->current();

        $path = match ($asset) {
            'logo-light' => $settings?->logo_light_path,
            'logo-dark' => $settings?->logo_dark_path,
            'favicon' => $settings?->favicon_path,
            default => null,
        };

        abort_unless(is_string($path), 404);

        return $this->assets->response($path);
    }

    /**
     * Serve a workspace logo.
     */
    public function workspace(int $team): StreamedResponse
    {
        $record = Team::query()->findOrFail($team);

        abort_unless(is_string($record->logo_path), 404);

        return $this->assets->response($record->logo_path);
    }
}
