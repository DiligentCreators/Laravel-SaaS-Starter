<?php

namespace App\Billing;

use App\Enums\InvoiceStatus;
use App\Enums\TenantStatus;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Team;
use App\Modules\ModuleManager;
use App\Modules\ModuleRegistry;
use Illuminate\Support\Facades\DB;
use Laravel\Cashier\Subscription;

class PlatformAnalytics
{
    public function __construct(
        private ModuleRegistry $registry,
        private ModuleManager $modules,
    ) {}

    /**
     * Build Central financial and usage analytics.
     *
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        $subscriptionQuery = Subscription::query();
        $statusBreakdown = (clone $subscriptionQuery)
            ->select('stripe_status', DB::raw('count(*) as aggregate'))
            ->groupBy('stripe_status')
            ->pluck('aggregate', 'stripe_status')
            ->map(fn (mixed $count): int => (int) $count)
            ->all();

        $activeSubscriptions = (clone $subscriptionQuery)
            ->whereIn('stripe_status', ['active', 'trialing', 'past_due'])
            ->count();

        $invoices = Invoice::query()->withoutTenantScope();

        $invoiceTotals = [
            'total' => (clone $invoices)->count(),
            'paid' => (clone $invoices)->where('status', InvoiceStatus::Paid)->count(),
            'open' => (clone $invoices)->where('status', InvoiceStatus::Open)->count(),
            'overdue' => (clone $invoices)->where('status', InvoiceStatus::Overdue)->count(),
            'revenue_minor' => (int) (clone $invoices)->where('status', InvoiceStatus::Paid)->sum('total_minor'),
            'open_minor' => (int) (clone $invoices)->where('status', InvoiceStatus::Open)->sum('total_minor'),
            'overdue_minor' => (int) (clone $invoices)->where('status', InvoiceStatus::Overdue)->sum('total_minor'),
        ];

        $topPlans = Plan::query()
            ->withCount(['teams as workspaces_count' => fn ($query) => $query->where('status', TenantStatus::Active)])
            ->orderByDesc('workspaces_count')
            ->orderBy('name')
            ->limit(5)
            ->get()
            ->map(fn (Plan $plan) => [
                'name' => $plan->name,
                'slug' => $plan->slug,
                'workspaces' => (int) $plan->workspaces_count,
            ])
            ->all();

        $moduleUsage = [];

        foreach ($this->registry->all() as $module) {
            if ($module->key() === 'platform') {
                continue;
            }

            $enabledCount = 0;

            Team::query()
                ->where('status', TenantStatus::Active)
                ->orderBy('id')
                ->each(function (Team $team) use ($module, &$enabledCount): void {
                    if ($this->modules->enabledFor($team, $module->key())) {
                        $enabledCount++;
                    }
                });

            $moduleUsage[] = [
                'key' => $module->key(),
                'name' => $module->name(),
                'enabledWorkspaces' => $enabledCount,
            ];
        }

        usort($moduleUsage, fn (array $left, array $right): int => $right['enabledWorkspaces'] <=> $left['enabledWorkspaces']);

        return [
            'subscriptions' => [
                'active' => $activeSubscriptions,
                'total' => (clone $subscriptionQuery)->count(),
                'statuses' => $statusBreakdown,
            ],
            'invoices' => $invoiceTotals,
            'topPlans' => $topPlans,
            'topModules' => array_slice($moduleUsage, 0, 5),
        ];
    }
}
