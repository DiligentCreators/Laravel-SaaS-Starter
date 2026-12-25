<?php

namespace App\Http\Controllers\Platform;

use App\Billing\PlatformAnalytics;
use App\Billing\WorkspaceInvoiceCalculator;
use App\Enums\BillingMode;
use App\Enums\MailDelivery as MailDeliveryMode;
use App\Enums\MailDriver;
use App\Http\Controllers\Controller;
use App\Mail\MailSettings;
use App\Modules\ModuleRegistry;
use App\Product\ProductSettings;
use App\Theme\ThemePresets;
use App\Theme\ThemeResolver;
use App\Theme\ThemeTokens;
use App\WebPush\WebPushSettings;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    /**
     * @var list<string>
     */
    public const TABS = ['general', 'appearance', 'routing', 'mail', 'billing', 'push'];

    public function __construct(
        private ProductSettings $productSettings,
        private ThemeResolver $themes,
        private ThemeTokens $tokens,
        private ThemePresets $presets,
        private MailSettings $mailSettings,
        private WebPushSettings $webPushSettings,
        private PlatformAnalytics $analytics,
        private WorkspaceInvoiceCalculator $calculator,
        private ModuleRegistry $registry,
    ) {}

    /**
     * Show the Central platform settings hub.
     */
    public function index(Request $request): Response
    {
        $tab = $request->string('tab')->toString();

        if (! in_array($tab, self::TABS, true)) {
            $tab = 'general';
        }

        $theme = $this->themes->centralTheme();
        $resolved = $this->tokens->resolve($theme);
        $product = $this->productSettings->formState();

        return Inertia::render('platform/settings/index', [
            'tab' => $tab,
            'product' => [
                'settings' => $product,
                'modules' => $this->productSettings->moduleOptions(),
                'identifications' => $this->productSettings->identificationOptions(),
                'smsDrivers' => [
                    ['value' => 'log', 'label' => 'Log'],
                ],
            ],
            'appearance' => [
                'settings' => [
                    'preset' => $theme['preset'],
                    'light' => $theme['light'],
                    'dark' => $theme['dark'],
                    'allow_workspace_theme_override' => $this->themes->allowsWorkspaceOverride(),
                ],
                'presets' => $this->presets->options(),
                'defaults' => $this->presets->defaults(),
                'contrast' => [
                    'light' => $resolved['light']['contrast'],
                    'dark' => $resolved['dark']['contrast'],
                ],
                'cascade' => $this->themes->cascadeCounts(),
            ],
            'mail' => [
                'settings' => $this->mailSettings->formState(),
                'mailers' => collect(MailDriver::cases())->map(fn (MailDriver $driver) => [
                    'value' => $driver->value,
                    'label' => $driver->label(),
                ])->values(),
                'deliveries' => collect(MailDeliveryMode::cases())->map(fn (MailDeliveryMode $delivery) => [
                    'value' => $delivery->value,
                    'label' => $delivery->label(),
                ])->values(),
            ],
            'billing' => [
                'settings' => [
                    'billing_mode' => $product['billing_mode'],
                    'workspace_price_minor' => $product['workspace_price_minor'],
                    'module_prices' => $this->calculator->normalizedModulePrices(
                        is_array($product['module_prices'] ?? null) ? $product['module_prices'] : [],
                    ),
                    'billing_currency' => $product['billing_currency'],
                    'stripe_key_configured' => $product['stripe_key_configured'],
                    'stripe_secret_configured' => $product['stripe_secret_configured'],
                    'stripe_webhook_secret_configured' => $product['stripe_webhook_secret_configured'],
                    'cashier_currency' => $product['cashier_currency'],
                ],
                'modes' => collect(BillingMode::cases())
                    ->map(fn (BillingMode $mode) => [
                        'value' => $mode->value,
                        'label' => $mode->label(),
                    ])
                    ->values(),
                'modules' => collect($this->registry->all())
                    ->reject(fn ($module) => $module->key() === 'platform')
                    ->map(fn ($module) => [
                        'key' => $module->key(),
                        'name' => $module->name(),
                    ])
                    ->values(),
                'analytics' => $tab === 'billing' ? $this->analytics->snapshot() : null,
            ],
            'push' => [
                'settings' => $this->webPushSettings->formState(),
            ],
        ]);
    }
}
