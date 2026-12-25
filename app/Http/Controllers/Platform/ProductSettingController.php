<?php

namespace App\Http\Controllers\Platform;

use App\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\UpdateProductSettingRequest;
use App\Product\ApplyProductSettings;
use App\Product\ProductSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;

class ProductSettingController extends Controller
{
    public function __construct(
        private ProductSettings $productSettings,
        private ApplyProductSettings $applyProductSettings,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * Show the platform product settings form.
     */
    public function edit(): RedirectResponse
    {
        return to_route('platform.settings', ['tab' => 'general']);
    }

    /**
     * Update platform product settings.
     */
    public function update(UpdateProductSettingRequest $request): RedirectResponse
    {
        $previousPrefix = (string) config('product.central_prefix', 'platform');
        $previousMode = (string) config('product.identification');

        $settings = $this->productSettings->save($request->safe()->only([
            'product_name',
            'central_prefix',
            'identification',
            'central_domain',
            'domain_verification_prefix',
            'modules',
            'support_address',
            'sms_driver',
            'sms_from',
            'google_client_id',
            'google_client_secret',
            'google_redirect_uri',
            'github_client_id',
            'github_client_secret',
            'github_redirect_uri',
            'stripe_key',
            'stripe_secret',
            'stripe_webhook_secret',
            'cashier_currency',
            'reverb_app_id',
            'reverb_app_key',
            'reverb_app_secret',
            'reverb_host',
            'reverb_port',
            'reverb_scheme',
            'demo_enabled',
        ]));

        $this->applyProductSettings->apply();

        URL::defaults([
            'central_prefix' => $settings->central_prefix,
        ]);

        $this->auditLogger->record(
            $request->user(),
            null,
            'platform.product.settings.updated',
            $settings,
            [
                'identification' => $settings->identificationValue(),
                'modules' => $settings->modules,
                'central_prefix' => $settings->central_prefix,
            ],
        );

        if ($previousPrefix !== $settings->central_prefix) {
            $this->auditLogger->record(
                $request->user(),
                null,
                'platform.central.prefix.updated',
                $settings,
                [
                    'from' => $previousPrefix,
                    'to' => $settings->central_prefix,
                ],
            );
        }

        if ($previousMode !== $settings->identificationValue()) {
            $this->auditLogger->record(
                $request->user(),
                null,
                'platform.routing.mode.updated',
                $settings,
                [
                    'from' => $previousMode,
                    'to' => $settings->identificationValue(),
                ],
            );
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Product settings saved.')]);

        return redirect()->to($request->settingsHubUrl());
    }
}
