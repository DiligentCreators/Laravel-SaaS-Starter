<?php

namespace App\Modules\Billing;

use App\Modules\Module;

class BillingModule extends Module
{
    public function key(): string
    {
        return 'billing';
    }

    public function name(): string
    {
        return 'Billing';
    }

    public function description(): string
    {
        return 'Team plans, seats, and Stripe checkout.';
    }

    public function category(): string
    {
        return 'foundation';
    }

    public function enabledByDefault(): bool
    {
        return true;
    }

    public function permissions(): array
    {
        return [
            $this->permission('billing.view', 'View billing', 'billing', 'Billing', 'view', 'Plans, seats, and invoices.'),
            $this->permission('billing.edit', 'Manage billing', 'billing', 'Billing', 'edit'),
        ];
    }
}
