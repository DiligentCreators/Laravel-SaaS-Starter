<?php

namespace App\Models;

use App\Enums\BillingMode;
use App\Enums\TenantIdentification;
use App\Settings\RuntimeSettingsCache;
use Database\Factories\ProductSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $product_name
 * @property string $central_prefix
 * @property list<string>|null $previous_central_prefixes
 * @property TenantIdentification $identification
 * @property string $central_domain
 * @property string $domain_verification_prefix
 * @property array<string, bool> $modules
 * @property string|null $support_address
 * @property string|null $sms_driver
 * @property string|null $sms_from
 * @property string|null $google_client_id
 * @property string|null $google_client_secret
 * @property string|null $google_redirect_uri
 * @property string|null $github_client_id
 * @property string|null $github_client_secret
 * @property string|null $github_redirect_uri
 * @property string|null $stripe_key
 * @property string|null $stripe_secret
 * @property string|null $stripe_webhook_secret
 * @property string|null $cashier_currency
 * @property BillingMode $billing_mode
 * @property int $workspace_price_minor
 * @property array<string, int>|null $module_prices
 * @property string $billing_currency
 * @property string|null $reverb_app_id
 * @property string|null $reverb_app_key
 * @property string|null $reverb_app_secret
 * @property string|null $reverb_host
 * @property int|null $reverb_port
 * @property string|null $reverb_scheme
 * @property bool $demo_enabled
 * @property array<string, mixed>|null $theme
 * @property bool $allow_workspace_theme_override
 * @property bool $allow_workspace_mail_override
 * @property string|null $logo_light_path
 * @property string|null $logo_dark_path
 * @property string|null $favicon_path
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'product_name',
    'central_prefix',
    'previous_central_prefixes',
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
    'billing_mode',
    'workspace_price_minor',
    'module_prices',
    'billing_currency',
    'reverb_app_id',
    'reverb_app_key',
    'reverb_app_secret',
    'reverb_host',
    'reverb_port',
    'reverb_scheme',
    'demo_enabled',
    'theme',
    'allow_workspace_theme_override',
    'allow_workspace_mail_override',
    'logo_light_path',
    'logo_dark_path',
    'favicon_path',
])]
#[Hidden([
    'google_client_secret',
    'github_client_secret',
    'stripe_key',
    'stripe_secret',
    'stripe_webhook_secret',
    'reverb_app_secret',
])]
class ProductSetting extends Model
{
    /** @use HasFactory<ProductSettingFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'demo_enabled' => false,
        'central_prefix' => 'platform',
        'billing_mode' => 'per_workspace',
        'workspace_price_minor' => 0,
        'billing_currency' => 'usd',
        'allow_workspace_theme_override' => true,
        'allow_workspace_mail_override' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'identification' => TenantIdentification::class,
            'previous_central_prefixes' => 'array',
            'modules' => 'array',
            'google_client_secret' => 'encrypted',
            'github_client_secret' => 'encrypted',
            'stripe_key' => 'encrypted',
            'stripe_secret' => 'encrypted',
            'stripe_webhook_secret' => 'encrypted',
            'reverb_app_secret' => 'encrypted',
            'reverb_port' => 'integer',
            'demo_enabled' => 'boolean',
            'billing_mode' => BillingMode::class,
            'workspace_price_minor' => 'integer',
            'module_prices' => 'array',
            'theme' => 'array',
            'allow_workspace_theme_override' => 'boolean',
            'allow_workspace_mail_override' => 'boolean',
        ];
    }

    /**
     * Get the stored identification mode, with a safe fallback.
     */
    public function identificationValue(): string
    {
        $identification = $this->getAttributes()['identification'] ?? null;

        if ($identification instanceof TenantIdentification) {
            return $identification->value;
        }

        return is_string($identification) && $identification !== ''
            ? $identification
            : TenantIdentification::Path->value;
    }

    /**
     * Get the stored billing mode, with a safe fallback.
     */
    public function billingModeValue(): string
    {
        $mode = $this->getAttributes()['billing_mode'] ?? null;

        if ($mode instanceof BillingMode) {
            return $mode->value;
        }

        return is_string($mode) && $mode !== ''
            ? $mode
            : BillingMode::PerWorkspace->value;
    }

    /**
     * Invalidate cached product settings after writes.
     */
    protected static function booted(): void
    {
        static::saved(function (): void {
            app(RuntimeSettingsCache::class)->forget(RuntimeSettingsCache::PRODUCT);
        });

        static::deleted(function (): void {
            app(RuntimeSettingsCache::class)->forget(RuntimeSettingsCache::PRODUCT);
        });
    }
}
