<?php

namespace App\Product;

use App\Models\ProductSetting;

class ApplyProductSettings
{
    public function __construct(private ProductSettings $productSettings) {}

    /**
     * Apply stored product settings to the runtime configuration.
     */
    public function apply(): void
    {
        $settings = $this->productSettings->current();

        if ($settings === null) {
            return;
        }

        $this->applyProduct($settings);
        $this->applySocialite($settings);
        $this->applyBilling($settings);
        $this->applySms($settings);
        $this->applyRealtime($settings);
        $this->applyDemo($settings);
    }

    /**
     * Apply product identity, modules, and domain settings.
     */
    private function applyProduct(ProductSetting $settings): void
    {
        $modules = $this->productSettings->normalizedModules($settings->modules);

        $identification = $settings->identificationValue();
        $centralDomain = strtolower($settings->central_domain);

        config([
            'product.name' => $settings->product_name,
            'product.identification' => $identification,
            'product.central_domain' => $centralDomain,
            'product.central_prefix' => $settings->central_prefix ?: 'platform',
            'product.previous_central_prefixes' => $settings->previous_central_prefixes ?? [],
            'product.domains.verification_prefix' => $settings->domain_verification_prefix,
            'product.modules' => $modules,
            'product.support.address' => $settings->support_address,
            'product.billing_mode' => $settings->billingModeValue(),
            'product.workspace_price_minor' => (int) ($settings->workspace_price_minor ?? 0),
            'product.module_prices' => $settings->module_prices ?? [],
            'product.billing_currency' => $settings->billing_currency ?: ($settings->cashier_currency ?: 'usd'),
            'app.name' => $settings->product_name,
        ]);

        if ($identification === 'subdomain' && $centralDomain !== '') {
            config(['session.domain' => '.'.$centralDomain]);
        }
    }

    /**
     * Apply social login credentials.
     */
    private function applySocialite(ProductSetting $settings): void
    {
        config([
            'services.google.client_id' => $settings->google_client_id ?: config('services.google.client_id'),
            'services.google.client_secret' => $settings->google_client_secret ?: config('services.google.client_secret'),
            'services.google.redirect' => $settings->google_redirect_uri ?: config('services.google.redirect'),
            'services.github.client_id' => $settings->github_client_id ?: config('services.github.client_id'),
            'services.github.client_secret' => $settings->github_client_secret ?: config('services.github.client_secret'),
            'services.github.redirect' => $settings->github_redirect_uri ?: config('services.github.redirect'),
        ]);
    }

    /**
     * Apply Stripe and Cashier credentials.
     */
    private function applyBilling(ProductSetting $settings): void
    {
        config([
            'cashier.key' => $settings->stripe_key ?: config('cashier.key'),
            'cashier.secret' => $settings->stripe_secret ?: config('cashier.secret'),
            'cashier.webhook.secret' => $settings->stripe_webhook_secret ?: config('cashier.webhook.secret'),
            'cashier.currency' => $settings->cashier_currency ?: config('cashier.currency'),
        ]);
    }

    /**
     * Apply SMS driver settings.
     */
    private function applySms(ProductSetting $settings): void
    {
        config([
            'sms.default' => $settings->sms_driver ?: config('sms.default'),
            'sms.from' => $settings->sms_from ?: config('sms.from'),
        ]);
    }

    /**
     * Apply Reverb settings and switch broadcasting when realtime is enabled.
     */
    private function applyRealtime(ProductSetting $settings): void
    {
        $modules = $this->productSettings->normalizedModules($settings->modules);
        $realtimeEnabled = $modules['realtime'] ?? false;

        config([
            'reverb.apps.apps.0.app_id' => $settings->reverb_app_id ?: config('reverb.apps.apps.0.app_id'),
            'reverb.apps.apps.0.key' => $settings->reverb_app_key ?: config('reverb.apps.apps.0.key'),
            'reverb.apps.apps.0.secret' => $settings->reverb_app_secret ?: config('reverb.apps.apps.0.secret'),
            'reverb.apps.apps.0.options.host' => $settings->reverb_host ?: config('reverb.apps.apps.0.options.host'),
            'reverb.apps.apps.0.options.port' => $settings->reverb_port ?: config('reverb.apps.apps.0.options.port'),
            'reverb.apps.apps.0.options.scheme' => $settings->reverb_scheme ?: config('reverb.apps.apps.0.options.scheme'),
            'reverb.servers.reverb.hostname' => $settings->reverb_host ?: config('reverb.servers.reverb.hostname'),
            'broadcasting.connections.reverb.app_id' => $settings->reverb_app_id ?: config('broadcasting.connections.reverb.app_id'),
            'broadcasting.connections.reverb.key' => $settings->reverb_app_key ?: config('broadcasting.connections.reverb.key'),
            'broadcasting.connections.reverb.secret' => $settings->reverb_app_secret ?: config('broadcasting.connections.reverb.secret'),
            'broadcasting.connections.reverb.options.host' => $settings->reverb_host ?: config('broadcasting.connections.reverb.options.host'),
            'broadcasting.connections.reverb.options.port' => $settings->reverb_port ?: config('broadcasting.connections.reverb.options.port'),
            'broadcasting.connections.reverb.options.scheme' => $settings->reverb_scheme ?: config('broadcasting.connections.reverb.options.scheme'),
            'broadcasting.connections.reverb.options.useTLS' => ($settings->reverb_scheme ?: config('broadcasting.connections.reverb.options.scheme')) === 'https',
            'broadcasting.default' => $realtimeEnabled ? 'reverb' : 'log',
        ]);
    }

    /**
     * Apply the demo catalog flag used by seeders and sync commands.
     */
    private function applyDemo(ProductSetting $settings): void
    {
        config([
            'demo.enabled' => $settings->demo_enabled,
        ]);
    }
}
