<?php

namespace App\Support;

use App\Audit\AuditActionLabels;
use App\Enums\EmailLogStatus;
use App\Enums\TenantStatus;
use App\Models\AuditLog;
use App\Models\EmailLog;
use App\Models\Team;
use App\Modules\ModuleRegistry;

class PlatformHealth
{
    public function __construct(private ModuleRegistry $registry) {}

    /**
     * Lightweight Central KPI counts. Does not run billing analytics.
     *
     * @return array{
     *     tenants: int,
     *     activeTenants: int,
     *     suspendedTenants: int,
     *     enabledModules: int,
     *     installedModules: int,
     *     disabledModules: int,
     *     mailHealth: float,
     *     mailSent: int,
     *     mailFailed: int,
     *     events24h: int,
     *     lastEventAt: string|null,
     *     lastEventAction: string|null,
     *     lastEventLabel: string|null
     * }
     */
    public function snapshot(): array
    {
        $enabledModules = collect(Product::modules())->filter()->count();
        $installedModules = count($this->registry->keys());
        $mailSince = now()->subDay();
        $mailSent = EmailLog::query()->central()->where('created_at', '>=', $mailSince)->where('status', EmailLogStatus::Sent)->count();
        $mailFailed = EmailLog::query()->central()->where('created_at', '>=', $mailSince)->where('status', EmailLogStatus::Failed)->count();
        $mailTotal = $mailSent + $mailFailed;
        $lastEvent = AuditLog::query()
            ->withoutTenantScope()
            ->latest()
            ->orderByDesc('id')
            ->first();

        return [
            'tenants' => Team::query()->count(),
            'activeTenants' => Team::query()->where('status', TenantStatus::Active)->count(),
            'suspendedTenants' => Team::query()->where('status', TenantStatus::Suspended)->count(),
            'enabledModules' => $enabledModules,
            'installedModules' => $installedModules,
            'disabledModules' => max(0, $installedModules - $enabledModules),
            'mailHealth' => $mailTotal === 0 ? 100.0 : round(($mailSent / $mailTotal) * 100, 1),
            'mailSent' => $mailSent,
            'mailFailed' => $mailFailed,
            'events24h' => AuditLog::query()->withoutTenantScope()->where('created_at', '>=', now()->subDay())->count(),
            'lastEventAt' => $lastEvent?->created_at?->toIso8601String(),
            'lastEventAction' => $lastEvent?->action,
            'lastEventLabel' => $lastEvent === null ? null : AuditActionLabels::label($lastEvent->action),
        ];
    }
}
