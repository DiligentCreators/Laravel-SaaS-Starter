<?php

namespace App\Http\Controllers\Platform;

use App\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\UpdateProductSettingRequest;
use App\Product\ApplyProductSettings;
use App\Product\ProductSettings;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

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
    public function edit(): Response
    {
        return Inertia::render('platform/product/edit', [
            'settings' => $this->productSettings->formState(),
            'modules' => $this->productSettings->moduleOptions(),
            'identifications' => $this->productSettings->identificationOptions(),
            'smsDrivers' => [
                ['value' => 'log', 'label' => 'Log'],
            ],
        ]);
    }

    /**
     * Update platform product settings.
     */
    public function update(UpdateProductSettingRequest $request): RedirectResponse
    {
        $settings = $this->productSettings->save($request->safe()->only([
            'product_name',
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

        $this->auditLogger->record(
            $request->user(),
            null,
            'platform.product.settings.updated',
            $settings,
            [
                'identification' => $settings->identification->value,
                'modules' => $settings->modules,
            ],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Product settings saved.')]);

        return to_route('platform.product.edit');
    }
}
