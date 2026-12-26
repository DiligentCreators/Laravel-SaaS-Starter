<?php

namespace App\Product;

use App\Branding\BrandAssetUrls;
use App\Enums\TenantIdentification;
use App\Models\ProductSetting;
use App\Modules\ModuleRegistry;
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
        return app(ModuleRegistry::class)->keys();
    }

    /**
     * Get the stored product settings, if the table is ready.
     */
    public function current(): ?ProductSetting
    {
        $attributes = $this->cachedAttributes();

        if (is_array($attributes) && $this->attributesAreStale($attributes)) {
            $this->cache->forget(RuntimeSettingsCache::PRODUCT);
            $attributes = $this->cachedAttributes();
        }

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
                'central_prefix' => (string) config('product.central_prefix', 'platform'),
                'previous_central_prefixes' => config('product.previous_central_prefixes', []),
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
                'billing_mode' => (string) config('product.billing_mode', 'per_workspace'),
                'workspace_price_minor' => (int) config('product.workspace_price_minor', 0),
                'module_prices' => config('product.module_prices', []),
                'billing_currency' => (string) config('product.billing_currency', config('cashier.currency', 'usd')),
                'reverb_app_id' => config('reverb.apps.apps.0.app_id'),
                'reverb_app_key' => config('reverb.apps.apps.0.key'),
                'reverb_app_secret_configured' => filled(config('reverb.apps.apps.0.secret')),
                'reverb_host' => config('broadcasting.connections.reverb.options.host'),
                'reverb_port' => (int) config('broadcasting.connections.reverb.options.port', 8080),
                'reverb_scheme' => config('broadcasting.connections.reverb.options.scheme', 'http'),
                'demo_enabled' => (bool) config('demo.enabled', false),
                'allow_workspace_mail_override' => false,
                'logo_light_url' => null,
                'logo_dark_url' => null,
                'favicon_url' => null,
            ];
        }

        return [
            'product_name' => $settings->product_name,
            'central_prefix' => $settings->central_prefix ?: 'platform',
            'previous_central_prefixes' => $settings->previous_central_prefixes ?? [],
            'identification' => $settings->identificationValue(),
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
            'billing_mode' => $settings->billingModeValue(),
            'workspace_price_minor' => (int) ($settings->workspace_price_minor ?? 0),
            'module_prices' => $settings->module_prices ?? [],
            'billing_currency' => $settings->billing_currency ?: ($settings->cashier_currency ?: 'usd'),
            'reverb_app_id' => $settings->reverb_app_id,
            'reverb_app_key' => $settings->reverb_app_key,
            'reverb_app_secret_configured' => filled($settings->reverb_app_secret) || filled(config('reverb.apps.apps.0.secret')),
            'reverb_host' => $settings->reverb_host,
            'reverb_port' => $settings->reverb_port,
            'reverb_scheme' => $settings->reverb_scheme,
            'demo_enabled' => $settings->demo_enabled,
            'allow_workspace_mail_override' => (bool) $settings->allow_workspace_mail_override,
            'logo_light_url' => app(BrandAssetUrls::class)->shared()['logoUrl'],
            'logo_dark_url' => app(BrandAssetUrls::class)->shared()['logoDarkUrl'],
            'favicon_url' => filled($settings->favicon_path)
                ? app(BrandAssetUrls::class)->shared()['faviconUrl']
                : null,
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

        $nextPrefix = isset($attributes['central_prefix'])
            ? strtolower((string) $attributes['central_prefix'])
            : ($settings->central_prefix ?: 'platform');
        $currentPrefix = $settings->exists ? ($settings->central_prefix ?: 'platform') : 'platform';
        $previous = $settings->previous_central_prefixes ?? [];

        if ($settings->exists && $nextPrefix !== $currentPrefix) {
            $previous[] = $currentPrefix;
            $previous = array_values(array_unique(array_filter(
                $previous,
                fn (string $prefix): bool => $prefix !== '' && $prefix !== $nextPrefix,
            )));
        }

        $attributes['central_prefix'] = $nextPrefix;
        $attributes['previous_central_prefixes'] = $previous;

        $settings->fill($attributes);
        $settings->save();

        return $settings->refresh();
    }

    /**
     * Load cached product setting attributes.
     *
     * @return array<string, mixed>|null
     */
    private function cachedAttributes(): ?array
    {
        return $this->cache->remember(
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
    }

    /**
     * Determine whether cached attributes predate the routing and billing columns.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function attributesAreStale(array $attributes): bool
    {
        return ! array_key_exists('central_prefix', $attributes)
            || ! array_key_exists('billing_mode', $attributes)
            || ! array_key_exists('allow_workspace_theme_override', $attributes)
            || ! array_key_exists('logo_light_path', $attributes)
            || ! array_key_exists('allow_workspace_mail_override', $attributes);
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
                    'label' => $mode->label(),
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
        $registry = app(ModuleRegistry::class);

        return array_values(
            collect($this->moduleKeys())
                ->map(function (string $key) use ($registry): array {
                    $module = $registry->get($key);

                    return [
                        'key' => $key,
                        'label' => $module?->name() ?? ucfirst($key),
                        'description' => $module?->description() ?? 'Product module.',
                        'locked' => $module?->locked() ?? false,
                    ];
                })
                ->all(),
        );
    }
}
