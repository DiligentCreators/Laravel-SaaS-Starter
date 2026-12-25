<?php

namespace App\Billing;

use App\Enums\TenantStatus;
use App\Models\Team;

class GenerateWorkspaceInvoices
{
    public function __construct(private GenerateWorkspaceInvoice $generateInvoice) {}

    /**
     * Invoice every billable workspace for the current billing period.
     */
    public function handle(): int
    {
        $created = 0;
        $periodStart = now()->startOfMonth();
        $periodEnd = now()->endOfMonth();

        Team::query()
            ->where('status', TenantStatus::Active)
            ->where('is_demo', false)
            ->orderBy('id')
            ->chunkById(100, function ($teams) use ($periodStart, $periodEnd, &$created): void {
                foreach ($teams as $team) {
                    $invoice = $this->generateInvoice->handle($team, periodStart: $periodStart, periodEnd: $periodEnd);

                    if ($invoice !== null && $invoice->wasRecentlyCreated) {
                        $created++;
                    }
                }
            });

        return $created;
    }
}
