<?php

namespace App\Http\Controllers\Platform;

use App\Audit\AuditLogger;
use App\Branding\BrandAssets;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\StoreBrandingAssetRequest;
use App\Models\ProductSetting;
use App\Product\ProductSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BrandingController extends Controller
{
    public function __construct(
        private ProductSettings $productSettings,
        private BrandAssets $assets,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * Store a Central logo or favicon.
     */
    public function store(StoreBrandingAssetRequest $request, string $asset): RedirectResponse
    {
        $settings = $this->settings();
        $column = $this->column($asset);
        $previous = $settings->{$column};

        $path = $this->assets->store($request->file('file'), BrandAssets::CENTRAL_DIRECTORY);

        $settings->forceFill([$column => $path])->save();
        $this->assets->delete(is_string($previous) ? $previous : null);

        $this->auditLogger->record(
            $request->user(),
            null,
            'platform.branding.updated',
            $settings,
            ['asset' => $asset],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Brand image saved.')]);

        return to_route('platform.settings', ['tab' => 'general']);
    }

    /**
     * Remove a Central logo or favicon and restore the fallback.
     */
    public function destroy(Request $request, string $asset): RedirectResponse
    {
        abort_unless($request->user()?->isPlatformAdmin(), 404);
        abort_unless(in_array($asset, ['logo-light', 'logo-dark', 'favicon'], true), 404);

        $settings = $this->settings();
        $column = $this->column($asset);
        $previous = $settings->{$column};

        $settings->forceFill([$column => null])->save();
        $this->assets->delete(is_string($previous) ? $previous : null);

        $this->auditLogger->record(
            $request->user(),
            null,
            'platform.branding.removed',
            $settings,
            ['asset' => $asset],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Brand image removed.')]);

        return to_route('platform.settings', ['tab' => 'general']);
    }

    /**
     * Map a route asset name to a settings column.
     */
    private function column(string $asset): string
    {
        return match ($asset) {
            'logo-light' => 'logo_light_path',
            'logo-dark' => 'logo_dark_path',
            'favicon' => 'favicon_path',
            default => abort(404),
        };
    }

    /**
     * Get or create the product settings row.
     */
    private function settings(): ProductSetting
    {
        return $this->productSettings->current() ?? $this->productSettings->save([
            'product_name' => (string) config('product.name'),
            'identification' => (string) config('product.identification'),
            'central_domain' => (string) config('product.central_domain'),
            'domain_verification_prefix' => (string) config('product.domains.verification_prefix'),
            'modules' => $this->productSettings->normalizedModules(null),
            'sms_driver' => 'log',
            'cashier_currency' => (string) config('cashier.currency', 'usd'),
            'demo_enabled' => (bool) config('demo.enabled', false),
        ]);
    }
}
