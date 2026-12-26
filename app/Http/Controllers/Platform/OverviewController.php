<?php

namespace App\Http\Controllers\Platform;

use App\Audit\AuditActionLabels;
use App\Billing\PlatformAnalytics;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\PlatformHealth;
use App\Support\Product;
use Inertia\Inertia;
use Inertia\Response;

class OverviewController extends Controller
{
    /**
     * Display the Central overview dashboard.
     */
    public function __invoke(PlatformAnalytics $analytics, PlatformHealth $health): Response
    {
        $enabledModules = collect(Product::modules())
            ->filter()
            ->keys()
            ->values();

        $kpis = $health->snapshot();

        $recentActivity = AuditLog::query()
            ->withoutTenantScope()
            ->with(['user', 'tenant'])
            ->latest()
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'actionLabel' => AuditActionLabels::label($log->action),
                'actor' => $log->user?->name,
                'tenant' => $log->tenant?->name,
                'createdAt' => $log->created_at?->toIso8601String(),
            ]);

        return Inertia::render('platform/overview', [
            'stats' => [
                'tenants' => $kpis['tenants'],
                'activeTenants' => $kpis['activeTenants'],
                'suspendedTenants' => $kpis['suspendedTenants'],
                'users' => User::query()->count(),
                'enabledModules' => $kpis['enabledModules'],
                'installedModules' => $kpis['installedModules'],
                'disabledModules' => $kpis['disabledModules'],
                'mailHealth' => $kpis['mailHealth'],
                'mailSent' => $kpis['mailSent'],
                'mailFailed' => $kpis['mailFailed'],
                'events24h' => $kpis['events24h'],
                'lastEventAt' => $kpis['lastEventAt'],
                'lastEventAction' => $kpis['lastEventAction'],
                'lastEventLabel' => $kpis['lastEventLabel'],
            ],
            'enabledModules' => $enabledModules,
            'recentActivity' => $recentActivity,
            'billing' => $analytics->snapshot(),
        ]);
    }
}
