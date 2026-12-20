<?php

namespace App\Http\Controllers\Billing;

use App\Billing\PaymentProvider;
use App\Entitlements\EntitlementManager;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class BillingController extends Controller
{
    public function __construct(
        private EntitlementManager $entitlements,
        private PaymentProvider $payments,
    ) {}

    /**
     * Show the team's local billing and entitlement state.
     */
    public function show(Request $request, Team $current_team): Response
    {
        abort_unless($request->user()->belongsToTeam($current_team), 403);
        abort_unless($request->user()->ownsTeam($current_team), 403);

        $plan = $this->entitlements->plan($current_team);

        return Inertia::render('billing/show', [
            'plan' => $plan === null ? null : [
                'name' => $plan->name,
                'slug' => $plan->slug,
                'isFree' => $plan->is_free,
            ],
            'usage' => [
                'seats' => $this->entitlements->usedSeats($current_team),
                'seatLimit' => $this->entitlements->limit($current_team, 'seats'),
                'branches' => $current_team->branches()->count(),
                'branchLimit' => $this->entitlements->limit($current_team, 'branches'),
            ],
            'plans' => Plan::query()->orderBy('id')->get()->map(fn (Plan $availablePlan) => [
                'name' => $availablePlan->name,
                'slug' => $availablePlan->slug,
                'isFree' => $availablePlan->is_free,
                'checkoutAvailable' => ! $availablePlan->is_free && $this->payments->isConfigured() && filled($availablePlan->stripe_price_id),
            ]),
            'stripeConfigured' => $this->payments->isConfigured(),
        ]);
    }

    /**
     * Start checkout for a paid plan.
     */
    public function checkout(Request $request, Team $current_team): RedirectResponse
    {
        abort_unless($request->user()->ownsTeam($current_team), 403);

        $plan = Plan::query()->where('slug', $request->string('plan')->toString())->firstOrFail();

        try {
            return redirect()->away($this->payments->checkout($current_team, $plan));
        } catch (RuntimeException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return to_route('billing.show', $current_team);
        }
    }
}
