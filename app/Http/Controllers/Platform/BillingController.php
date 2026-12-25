<?php

namespace App\Http\Controllers\Platform;

use App\Audit\AuditLogger;
use App\Billing\GenerateWorkspaceInvoices;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\UpdateBillingSettingRequest;
use App\Product\ApplyProductSettings;
use App\Product\ProductSettings;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class BillingController extends Controller
{
    public function __construct(
        private ProductSettings $productSettings,
        private ApplyProductSettings $applyProductSettings,
        private GenerateWorkspaceInvoices $generateInvoices,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * Show Central billing settings and financial analytics.
     */
    public function index(): RedirectResponse
    {
        return to_route('platform.settings', ['tab' => 'billing']);
    }

    /**
     * Persist Central billing mode and prices.
     */
    public function update(UpdateBillingSettingRequest $request): RedirectResponse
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

        $settings->fill($request->safe()->only([
            'billing_mode',
            'workspace_price_minor',
            'module_prices',
            'billing_currency',
        ]));
        $settings->save();

        $this->applyProductSettings->apply();

        $this->auditLogger->record(
            $request->user(),
            null,
            'platform.billing.settings.updated',
            $settings,
            $request->safe()->only(['billing_mode', 'workspace_price_minor', 'billing_currency']),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Billing settings saved.')]);

        return to_route('platform.billing.index');
    }

    /**
     * Generate local invoices for every active workspace.
     */
    public function generateInvoices(): RedirectResponse
    {
        $this->generateInvoices->handle();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Workspace invoices generated.')]);

        return to_route('platform.billing.index');
    }
}
