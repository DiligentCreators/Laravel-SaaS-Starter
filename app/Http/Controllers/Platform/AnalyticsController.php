<?php

namespace App\Http\Controllers\Platform;

use App\Billing\PlatformAnalytics;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    /**
     * Display Central subscription, invoice, and usage analytics.
     */
    public function __invoke(PlatformAnalytics $analytics): Response
    {
        return Inertia::render('platform/analytics/index', [
            'analytics' => $analytics->snapshot(),
            'currency' => (string) config('product.billing_currency', config('cashier.currency', 'usd')),
        ]);
    }
}
