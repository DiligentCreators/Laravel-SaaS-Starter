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
}
