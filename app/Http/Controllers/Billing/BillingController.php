<?php

namespace App\Http\Controllers\Billing;

use App\Billing\PaymentProvider;
use App\Billing\WorkspaceInvoiceCalculator;
use App\Entitlements\EntitlementManager;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Plan;
use App\Models\Team;
use App\Product\ProductSettings;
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
        private WorkspaceInvoiceCalculator $calculator,
        private ProductSettings $productSettings,
    ) {}

    /**
     * Show the team's local billing and entitlement state.
     */
    public function show(Request $request, Team $current_team): Response
    {
        abort_unless($request->user()->belongsToTeam($current_team), 403);
        abort_unless($request->user()->hasWorkspacePermission($current_team, 'billing.view'), 403);

        $plan = $this->entitlements->plan($current_team);
        $subscription = $current_team->subscription('default');
        $settings = $this->productSettings->current();
        $preview = $this->calculator->calculate($current_team);

        return Inertia::render('billing/show', [
            'plan' => $plan === null ? null : [
                'name' => $plan->name,
                'slug' => $plan->slug,
                'isFree' => $plan->is_free,
            ],
            'billingMode' => $settings?->billingModeValue() ?? (string) config('product.billing_mode', 'per_workspace'),
            'preview' => [
                'mode' => $preview['mode']->value,
                'currency' => $preview['currency'],
                'total_minor' => $preview['total_minor'],
                'lines' => $preview['lines'],
            ],
            'subscription' => $subscription === null ? null : [
                'status' => $subscription->stripe_status,
                'price' => $subscription->stripe_price,
                'onTrial' => $subscription->onTrial(),
                'active' => $subscription->active(),
            ],
            'invoices' => Invoice::query()
                ->with('lines')
                ->latest()
                ->orderByDesc('id')
                ->get()
                ->map(fn (Invoice $invoice) => [
                    'id' => $invoice->id,
                    'number' => $invoice->number,
                    'status' => $invoice->status->value,
                    'statusLabel' => $invoice->status->label(),
                    'billingMode' => $invoice->billing_mode->value,
                    'currency' => $invoice->currency,
                    'totalMinor' => $invoice->total_minor,
                    'dueAt' => $invoice->due_at?->toIso8601String(),
                    'paidAt' => $invoice->paid_at?->toIso8601String(),
                    'lines' => $invoice->lines->map(fn (InvoiceLine $line) => [
                        'type' => $line->type,
                        'description' => $line->description,
                        'amountMinor' => $line->amount_minor,
                    ])->values(),
                ]),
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
        abort_unless($request->user()->hasWorkspacePermission($current_team, 'billing.edit'), 403);

        $plan = Plan::query()->where('slug', $request->string('plan')->toString())->firstOrFail();

        try {
            return redirect()->away($this->payments->checkout($current_team, $plan));
        } catch (RuntimeException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return to_route('billing.show', $current_team);
        }
    }
}
