<?php

namespace App\Http\Controllers\Platform;

use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Team;
use App\Models\User;
use App\Support\Product;
use Inertia\Inertia;
use Inertia\Response;

class OverviewController extends Controller
{
    /**
     * Display the Central overview dashboard.
     */
    public function __invoke(): Response
    {
        $enabledModules = collect(Product::modules())
            ->filter()
            ->keys()
            ->values();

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
            ],
            'enabledModules' => $enabledModules,
            'recentActivity' => $recentActivity,
        ]);
    }
}
