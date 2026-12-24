<?php

namespace App\Models;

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
 * @property string|null $reverb_app_id
 * @property string|null $reverb_app_key
 * @property string|null $reverb_app_secret
 * @property string|null $reverb_host
 * @property int|null $reverb_port
 * @property string|null $reverb_scheme
 * @property bool $demo_enabled
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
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
            'modules' => 'array',
            'google_client_secret' => 'encrypted',
            'github_client_secret' => 'encrypted',
            'stripe_key' => 'encrypted',
            'stripe_secret' => 'encrypted',
            'stripe_webhook_secret' => 'encrypted',
            'reverb_app_secret' => 'encrypted',
            'reverb_port' => 'integer',
            'demo_enabled' => 'boolean',
        ];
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
