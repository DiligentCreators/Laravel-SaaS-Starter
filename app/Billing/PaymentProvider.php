<?php

namespace App\Billing;

use App\Models\Plan;
use App\Models\Team;

interface PaymentProvider
{
    /**
     * Determine whether the provider is configured for checkout.
     */
    public function isConfigured(): bool;

    /**
     * Start checkout for the given team and plan.
     */
    public function checkout(Team $team, Plan $plan): string;
}
