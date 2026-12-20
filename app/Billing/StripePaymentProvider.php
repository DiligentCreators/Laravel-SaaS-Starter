<?php

namespace App\Billing;

use App\Models\Plan;
use App\Models\Team;
use RuntimeException;

class StripePaymentProvider implements PaymentProvider
{
    /**
     * Determine whether Stripe checkout can be started.
     */
    public function isConfigured(): bool
    {
        return filled(config('cashier.secret')) && filled(config('cashier.key'));
    }

    /**
     * Create a Stripe Checkout session for the team's paid plan.
     */
    public function checkout(Team $team, Plan $plan): string
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Stripe is not configured.');
        }

        if (blank($plan->stripe_price_id)) {
            throw new RuntimeException('The selected plan is not available for checkout.');
        }

        $checkout = $team->newSubscription('default', $plan->stripe_price_id)
            ->checkout([
                'success_url' => route('billing.show', $team).'?checkout=success',
                'cancel_url' => route('billing.show', $team).'?checkout=cancelled',
            ]);

        $url = $checkout->asStripeCheckoutSession()->url;

        if (! is_string($url) || $url === '') {
            throw new RuntimeException('Stripe did not return a checkout URL.');
        }

        return $url;
    }
}
