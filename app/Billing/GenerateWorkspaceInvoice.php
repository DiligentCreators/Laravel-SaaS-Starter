<?php

namespace App\Billing;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Team;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GenerateWorkspaceInvoice
{
    public function __construct(private WorkspaceInvoiceCalculator $calculator) {}

    /**
     * Persist a local invoice for the workspace using the active billing mode.
     */
    public function handle(
        Team $team,
        InvoiceStatus $status = InvoiceStatus::Open,
        ?CarbonInterface $periodStart = null,
        ?CarbonInterface $periodEnd = null,
    ): ?Invoice {
        $periodStart ??= now()->startOfMonth();
        $periodEnd ??= now()->endOfMonth();
        $calculation = $this->calculator->calculate($team);

        if ($calculation['total_minor'] <= 0) {
            return null;
        }

        try {
            return DB::transaction(function () use ($team, $status, $calculation, $periodStart, $periodEnd): Invoice {
                $existing = Invoice::query()
                    ->withoutTenantScope()
                    ->where('team_id', $team->id)
                    ->whereDate('period_start', $periodStart->toDateString())
                    ->lockForUpdate()
                    ->first();

                if ($existing instanceof Invoice) {
                    return $existing->load('lines');
                }

                $invoice = Invoice::query()->create([
                    'team_id' => $team->id,
                    'number' => 'INV-'.Str::upper(Str::random(10)),
                    'status' => $status,
                    'billing_mode' => $calculation['mode'],
                    'currency' => $calculation['currency'],
                    'total_minor' => $calculation['total_minor'],
                    'due_at' => now()->addDays(14),
                    'paid_at' => $status === InvoiceStatus::Paid ? now() : null,
                    'period_start' => $periodStart->toDateString(),
                    'period_end' => $periodEnd->toDateString(),
                ]);

                foreach ($calculation['lines'] as $line) {
                    $invoice->lines()->create($line);
                }

                return $invoice->load('lines');
            });
        } catch (UniqueConstraintViolationException) {
            return Invoice::query()
                ->withoutTenantScope()
                ->where('team_id', $team->id)
                ->whereDate('period_start', $periodStart->toDateString())
                ->first()
                ?->load('lines');
        }
    }
}
