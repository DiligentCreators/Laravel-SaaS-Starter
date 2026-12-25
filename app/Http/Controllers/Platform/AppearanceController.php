<?php

namespace App\Http\Controllers\Platform;

use App\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\UpdateAppearanceRequest;
use App\Product\ProductSettings;
use App\Theme\ThemeTokens;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class AppearanceController extends Controller
{
    public function __construct(
        private ProductSettings $productSettings,
        private ThemeTokens $tokens,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * Show the Central appearance settings form.
     */
    public function edit(): RedirectResponse
    {
        return to_route('platform.settings', ['tab' => 'appearance']);
    }

    /**
     * Persist the Central theme and cascade flag.
     */
    public function update(UpdateAppearanceRequest $request): RedirectResponse
    {
        $settings = $this->productSettings->current() ?? $this->productSettings->save([
            'product_name' => (string) config('product.name'),
            'identification' => (string) config('product.identification'),
            'central_domain' => (string) config('product.central_domain'),
            'domain_verification_prefix' => (string) config('product.domains.verification_prefix'),
            'modules' => $this->productSettings->normalizedModules(null),
            'sms_driver' => 'log',
            'cashier_currency' => (string) config('cashier.currency', 'usd'),
            'demo_enabled' => (bool) config('demo.enabled', false),
        ]);

        $before = [
            'theme' => $settings->theme,
            'allow_workspace_theme_override' => $settings->allow_workspace_theme_override,
        ];

        $theme = $this->tokens->fromInput($request->safe()->all());

        $settings->forceFill([
            'theme' => $theme,
            'allow_workspace_theme_override' => $request->boolean('allow_workspace_theme_override'),
        ])->save();

        $this->auditLogger->record(
            $request->user(),
            null,
            'platform.theme.updated',
            $settings,
            [
                'before' => $before,
                'after' => [
                    'theme' => $settings->theme,
                    'allow_workspace_theme_override' => $settings->allow_workspace_theme_override,
                ],
            ],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Global theme saved.')]);

        return to_route('platform.appearance.edit');
    }
}
