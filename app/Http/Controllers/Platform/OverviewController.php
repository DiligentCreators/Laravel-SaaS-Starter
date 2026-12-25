<?php

namespace App\Http\Controllers\Platform;

use App\Billing\PlatformAnalytics;
use App\Enums\EmailLogStatus;
use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\EmailLog;
use App\Models\Team;
use App\Models\User;
use App\Modules\ModuleRegistry;
use App\Support\Product;
use Inertia\Inertia;
use Inertia\Response;

class OverviewController extends Controller
{
    /**
     * Display the Central overview dashboard.
     */
    public function __invoke(PlatformAnalytics $analytics): Response
    {
        $enabledModules = collect(Product::modules())
            ->filter()
            ->keys()
            ->values();

        $mailSince = now()->subDay();
        $mailSent = EmailLog::query()->central()->where('created_at', '>=', $mailSince)->where('status', EmailLogStatus::Sent)->count();
        $mailFailed = EmailLog::query()->central()->where('created_at', '>=', $mailSince)->where('status', EmailLogStatus::Failed)->count();
        $mailTotal = $mailSent + $mailFailed;
        $mailHealth = $mailTotal === 0 ? 100.0 : round(($mailSent / $mailTotal) * 100, 1);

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
                'actor' => $log->user?->name,
                'tenant' => $log->tenant?->name,
                'createdAt' => $log->created_at?->toIso8601String(),
            ]);

        return Inertia::render('platform/overview', [
            'stats' => [
                'tenants' => Team::query()->count(),
                'activeTenants' => Team::query()->where('status', TenantStatus::Active)->count(),
                'suspendedTenants' => Team::query()->where('status', TenantStatus::Suspended)->count(),
                'users' => User::query()->count(),
                'enabledModules' => $enabledModules->count(),
                'installedModules' => count(app(ModuleRegistry::class)->keys()),
                'mailHealth' => $mailHealth,
                'mailSent' => $mailSent,
                'mailFailed' => $mailFailed,
                'events24h' => AuditLog::query()->withoutTenantScope()->where('created_at', '>=', now()->subDay())->count(),
            ],
            'enabledModules' => $enabledModules,
            'recentActivity' => $recentActivity,
            'billing' => $analytics->snapshot(),
        ]);
    }
}
