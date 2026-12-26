<?php

namespace Database\Factories;

use App\Enums\TenantIdentification;
use App\Models\ProductSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductSetting>
 */
class ProductSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_name' => 'DC SaaS Foundation',
            'central_prefix' => 'platform',
            'previous_central_prefixes' => [],
            'identification' => TenantIdentification::Path,
            'central_domain' => 'laravel-saas-starter.test',
            'domain_verification_prefix' => '_dc-foundation',
            'modules' => [
                'billing' => true,
                'branches' => true,
                'files' => true,
                'notifications' => true,
                'audit' => true,
                'api' => true,
                'platform' => true,
                'domains' => false,
                'socialite' => false,
                'sms' => false,
                'support' => false,
                'realtime' => false,
            ],
            'support_address' => null,
            'sms_driver' => 'log',
            'sms_from' => null,
            'google_client_id' => null,
            'google_client_secret' => null,
            'google_redirect_uri' => null,
            'github_client_id' => null,
            'github_client_secret' => null,
            'github_redirect_uri' => null,
            'stripe_key' => null,
            'stripe_secret' => null,
            'stripe_webhook_secret' => null,
            'cashier_currency' => 'usd',
            'billing_mode' => 'per_workspace',
            'workspace_price_minor' => 0,
            'module_prices' => [],
            'billing_currency' => 'usd',
            'reverb_app_id' => null,
            'reverb_app_key' => null,
            'reverb_app_secret' => null,
            'reverb_host' => null,
            'reverb_port' => null,
            'reverb_scheme' => null,
            'demo_enabled' => false,
            'theme' => null,
            'allow_workspace_theme_override' => true,
            'allow_workspace_mail_override' => false,
        ];
    }

    /**
     * Enable optional modules used during demonstration.
     */
    public function withOptionalModules(): static
    {
        return $this->state(fn (array $attributes) => [
            'modules' => [
                ...(is_array($attributes['modules'] ?? null) ? $attributes['modules'] : []),
                'domains' => true,
                'socialite' => true,
                'sms' => true,
                'support' => true,
                'realtime' => true,
                'platform' => true,
            ],
        ]);
    }
}
