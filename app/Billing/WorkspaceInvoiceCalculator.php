<?php

namespace App\Billing;

use App\Enums\BillingMode;
use App\Models\Team;
use App\Modules\ModuleManager;
use App\Modules\ModuleRegistry;
use App\Product\ProductSettings;

class WorkspaceInvoiceCalculator
{
    public function __construct(
        private ProductSettings $productSettings,
        private ModuleManager $modules,
        private ModuleRegistry $registry,
    ) {}

    /**
     * Calculate invoice line items for a workspace in the active billing mode.
     *
     * Per-module and hybrid charges use the Central entitlement for each module.
     * A workspace toggle only hides the module; it does not remove the charge.
     *
     * @return array{mode: BillingMode, currency: string, total_minor: int, lines: list<array{type: string, module_key: string|null, description: string, quantity: int, unit_amount_minor: int, amount_minor: int}>}
     */
    public function calculate(Team $team): array
    {
        $settings = $this->productSettings->current();
        $mode = $settings === null
            ? (BillingMode::tryFrom((string) config('product.billing_mode', BillingMode::PerWorkspace->value)) ?? BillingMode::PerWorkspace)
            : $settings->billing_mode;
        $currency = strtolower((string) ($settings === null
            ? config('product.billing_currency', config('cashier.currency', 'usd'))
            : ($settings->billing_currency ?: $settings->cashier_currency ?: config('product.billing_currency', config('cashier.currency', 'usd')))));
        $workspacePrice = $settings === null
            ? (int) config('product.workspace_price_minor', 0)
            : $settings->workspace_price_minor;
        $modulePrices = $this->normalizedModulePrices($settings === null ? null : $settings->module_prices);

        $lines = [];

        if ($mode->chargesWorkspace()) {
            $lines[] = [
                'type' => 'workspace',
                'module_key' => null,
                'description' => 'Workspace: '.$team->name,
                'quantity' => 1,
                'unit_amount_minor' => $workspacePrice,
                'amount_minor' => $workspacePrice,
            ];
        }

        if ($mode->chargesModules()) {
            foreach ($this->registry->all() as $module) {
                if ($module->key() === 'platform') {
                    continue;
                }

                if (! $this->modules->allowedByCentral($team, $module->key())) {
                    continue;
                }

                $price = $modulePrices[$module->key()] ?? 0;

                $lines[] = [
                    'type' => 'module',
                    'module_key' => $module->key(),
                    'description' => 'Module: '.$module->name(),
                    'quantity' => 1,
                    'unit_amount_minor' => $price,
                    'amount_minor' => $price,
                ];
            }
        }

        $total = array_sum(array_column($lines, 'amount_minor'));

        return [
            'mode' => $mode,
            'currency' => $currency,
            'total_minor' => $total,
            'lines' => $lines,
        ];
    }

    /**
     * Normalize stored module prices to integer minor units.
     *
     * @param  array<string, mixed>|null  $prices
     * @return array<string, int>
     */
    public function normalizedModulePrices(?array $prices): array
    {
        $normalized = [];

        foreach ($this->registry->keys() as $key) {
            $normalized[$key] = max(0, (int) ($prices[$key] ?? config('product.module_prices.'.$key, 0)));
        }

        return $normalized;
    }
}
