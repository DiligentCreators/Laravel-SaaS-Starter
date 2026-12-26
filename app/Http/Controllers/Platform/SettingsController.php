<?php

namespace App\Http\Controllers\Platform;

use App\Billing\PlatformAnalytics;
use App\Billing\WorkspaceInvoiceCalculator;
use App\Enums\BillingMode;
use App\Enums\MailDelivery as MailDeliveryMode;
use App\Enums\MailDriver;
use App\Http\Controllers\Controller;
use App\Mail\MailSettings;
use App\Models\Plan;
use App\Modules\ModuleRegistry;
use App\Product\ProductSettings;
use App\Support\PlatformHealth;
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
        private PlatformHealth $health,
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
            'kpis' => $this->health->snapshot(),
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
                'allow_workspace_mail_override' => (bool) ($product['allow_workspace_mail_override'] ?? false),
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
                    'workspace_price' => number_format(((int) $product['workspace_price_minor']) / 100, 2, '.', ''),
                    'module_prices' => $this->calculator->normalizedModulePrices(
                        is_array($product['module_prices'] ?? null) ? $product['module_prices'] : [],
                    ),
                    'module_prices_major' => collect($this->calculator->normalizedModulePrices(
                        is_array($product['module_prices'] ?? null) ? $product['module_prices'] : [],
                    ))->map(fn (int $minor) => number_format($minor / 100, 2, '.', ''))->all(),
                    'billing_currency' => $product['billing_currency'],
                    'stripe_key_configured' => $product['stripe_key_configured'],
                    'stripe_secret_configured' => $product['stripe_secret_configured'],
                    'stripe_webhook_secret_configured' => $product['stripe_webhook_secret_configured'],
                    'cashier_currency' => $product['cashier_currency'],
                    'stripe_mode' => $this->stripeMode(),
                    'stripe_connected' => (bool) $product['stripe_secret_configured'],
                    'webhook_url' => route('stripe.webhook'),
                ],
                'plans' => Plan::query()
                    ->orderBy('name')
                    ->get()
                    ->map(fn (Plan $plan) => [
                        'name' => $plan->name,
                        'slug' => $plan->slug,
                        'stripePriceId' => $plan->stripe_price_id,
                        'status' => filled($plan->stripe_price_id) ? 'configured' : 'unconfigured',
                    ])
                    ->values(),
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

    /**
     * Derive Stripe test or live mode from the configured key prefix.
     */
    private function stripeMode(): ?string
    {
        $settings = $this->productSettings->current();
        $key = (string) ($settings !== null && filled($settings->stripe_key) ? $settings->stripe_key : config('cashier.key'));
        $secret = (string) ($settings !== null && filled($settings->stripe_secret) ? $settings->stripe_secret : config('cashier.secret'));
        $sample = $secret !== '' ? $secret : $key;

        if (str_contains($sample, '_live_')) {
            return 'live';
        }

        if (str_contains($sample, '_test_')) {
            return 'test';
        }

        return null;
    }
}
