<?php

namespace App\Product;

use App\Enums\TenantIdentification;
use App\Models\ProductSetting;
use App\Settings\RuntimeSettingsCache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ProductSettings
{
    public function __construct(private RuntimeSettingsCache $cache) {}

    /**
     * Module keys managed by the platform product settings form.
     *
     * @return list<string>
     */
    public function moduleKeys(): array
    {
        /** @var array<string, mixed> $modules */
        $modules = config('product.modules', []);

        return array_keys($modules);
    }

    /**
     * Get the stored product settings, if the table is ready.
     */
    public function current(): ?ProductSetting
    {
        $attributes = $this->cache->remember(
            RuntimeSettingsCache::PRODUCT,
            'product_settings',
            function (): ?array {
                try {
                    if (! Schema::hasTable('product_settings')) {
                        return null;
                    }
                } catch (Throwable) {
                    return null;
                }

                return ProductSetting::query()->first()?->getAttributes();
            },
        );

        if (! is_array($attributes)) {
            return null;
        }

        return (new ProductSetting)->newFromBuilder($attributes);
    }

    /**
     * Build the form state shown to platform administrators.
     *
     * @return array<string, mixed>
     */
    public function formState(): array
    {
        $settings = $this->current();
        $modules = $this->normalizedModules($settings?->modules);

        if ($settings === null) {
            return [
                'product_name' => (string) config('product.name'),
                'identification' => (string) config('product.identification'),
                'central_domain' => (string) config('product.central_domain'),
                'domain_verification_prefix' => (string) config('product.domains.verification_prefix'),
                'modules' => $modules,
                'support_address' => config('product.support.address'),
                'sms_driver' => (string) config('sms.default', 'log'),
                'sms_from' => config('sms.from'),
                'google_client_id' => config('services.google.client_id'),
                'google_client_secret_configured' => filled(config('services.google.client_secret')),
                'google_redirect_uri' => config('services.google.redirect'),
                'github_client_id' => config('services.github.client_id'),
                'github_client_secret_configured' => filled(config('services.github.client_secret')),
                'github_redirect_uri' => config('services.github.redirect'),
                'stripe_key_configured' => filled(config('cashier.key')),
                'stripe_secret_configured' => filled(config('cashier.secret')),
                'stripe_webhook_secret_configured' => filled(config('cashier.webhook.secret')),
                'cashier_currency' => (string) config('cashier.currency', 'usd'),
                'reverb_app_id' => config('reverb.apps.apps.0.app_id'),
                'reverb_app_key' => config('reverb.apps.apps.0.key'),
                'reverb_app_secret_configured' => filled(config('reverb.apps.apps.0.secret')),
                'reverb_host' => config('broadcasting.connections.reverb.options.host'),
                'reverb_port' => (int) config('broadcasting.connections.reverb.options.port', 8080),
                'reverb_scheme' => config('broadcasting.connections.reverb.options.scheme', 'http'),
                'demo_enabled' => (bool) config('demo.enabled', false),
            ];
        }

        return [
            'product_name' => $settings->product_name,
            'identification' => $settings->identification->value,
            'central_domain' => $settings->central_domain,
            'domain_verification_prefix' => $settings->domain_verification_prefix,
            'modules' => $modules,
            'support_address' => $settings->support_address,
            'sms_driver' => $settings->sms_driver,
            'sms_from' => $settings->sms_from,
            'google_client_id' => $settings->google_client_id,
            'google_client_secret_configured' => filled($settings->google_client_secret) || filled(config('services.google.client_secret')),
            'google_redirect_uri' => $settings->google_redirect_uri,
            'github_client_id' => $settings->github_client_id,
            'github_client_secret_configured' => filled($settings->github_client_secret) || filled(config('services.github.client_secret')),
            'github_redirect_uri' => $settings->github_redirect_uri,
            'stripe_key_configured' => filled($settings->stripe_key) || filled(config('cashier.key')),
            'stripe_secret_configured' => filled($settings->stripe_secret) || filled(config('cashier.secret')),
            'stripe_webhook_secret_configured' => filled($settings->stripe_webhook_secret) || filled(config('cashier.webhook.secret')),
            'cashier_currency' => $settings->cashier_currency,
            'reverb_app_id' => $settings->reverb_app_id,
            'reverb_app_key' => $settings->reverb_app_key,
            'reverb_app_secret_configured' => filled($settings->reverb_app_secret) || filled(config('reverb.apps.apps.0.secret')),
            'reverb_host' => $settings->reverb_host,
            'reverb_port' => $settings->reverb_port,
            'reverb_scheme' => $settings->reverb_scheme,
            'demo_enabled' => $settings->demo_enabled,
        ];
    }

    /**
     * Persist product settings without overwriting blank secrets.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function save(array $attributes): ProductSetting
    {
        $settings = $this->current() ?? new ProductSetting;

        foreach ([
            'google_client_secret',
            'github_client_secret',
            'stripe_key',
            'stripe_secret',
            'stripe_webhook_secret',
            'reverb_app_secret',
        ] as $secret) {
            if (! filled($attributes[$secret] ?? null)) {
                unset($attributes[$secret]);
            }
        }

        $modules = $this->normalizedModules($attributes['modules'] ?? []);
        $modules['platform'] = true;
        $attributes['modules'] = $modules;

        $settings->fill($attributes);
        $settings->save();

        return $settings->refresh();
    }

    /**
     * Normalize module flags to a complete boolean map.
     *
     * @param  array<string, mixed>|null  $modules
     * @return array<string, bool>
     */
    public function normalizedModules(?array $modules): array
    {
        /** @var array<string, mixed> $configuredModules */
        $configuredModules = config('product.modules', []);

        $defaults = collect($configuredModules)
            ->map(fn (mixed $enabled): bool => (bool) $enabled)
            ->all();

        $normalized = [];

        foreach ($this->moduleKeys() as $key) {
            if (array_key_exists($key, $modules ?? [])) {
                $normalized[$key] = filter_var($modules[$key], FILTER_VALIDATE_BOOLEAN);
            } else {
                $normalized[$key] = $defaults[$key] ?? false;
            }
        }

        $normalized['platform'] = true;

        return $normalized;
    }

    /**
     * Options shown for tenant identification.
     *
     * @return list<array{value: string, label: string}>
     */
    public function identificationOptions(): array
    {
        return array_values(
            collect(TenantIdentification::cases())
                ->map(fn (TenantIdentification $mode) => [
                    'value' => $mode->value,
                    'label' => ucfirst($mode->value),
                ])
                ->all(),
        );
    }

    /**
     * Module labels for the platform UI.
     *
     * @return list<array{key: string, label: string, description: string, locked: bool}>
     */
    public function moduleOptions(): array
    {
        $descriptions = [
            'billing' => 'Team plans, seats, and Stripe checkout.',
            'branches' => 'Team branches and branch membership.',
            'files' => 'Private tenant file storage.',
            'notifications' => 'In-app notification center.',
            'audit' => 'Append-only team audit log.',
            'api' => 'Versioned Sanctum API tokens.',
            'platform' => 'Platform administration. Always enabled from this screen.',
            'domains' => 'Subdomain and custom domain resolution.',
            'socialite' => 'Google and GitHub sign-in.',
            'sms' => 'SMS sender skeleton for product code.',
            'support' => 'Authenticated team support requests.',
            'realtime' => 'Realtime broadcasting through Reverb.',
        ];

        return array_values(
            collect($this->moduleKeys())
                ->map(fn (string $key) => [
                    'key' => $key,
                    'label' => ucfirst($key),
                    'description' => $descriptions[$key] ?? 'Product module.',
                    'locked' => $key === 'platform',
                ])
                ->all(),
        );
    }
}
