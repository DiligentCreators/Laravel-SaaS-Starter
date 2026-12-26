<?php

namespace App\Http\Controllers\Platform;

use App\Audit\AuditActionLabels;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Team;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    /**
     * Display a searchable Central audit log.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'action' => ['nullable', 'string', 'max:255'],
            'tenant' => ['nullable', 'string', 'max:255'],
            'actor' => ['nullable', 'string', 'max:255'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $logs = AuditLog::query()
            ->withoutTenantScope()
            ->with(['user', 'tenant'])
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('action', 'like', '%'.$search.'%')
                        ->orWhereHas('user', function ($query) use ($search): void {
                            $query->where('email', 'like', '%'.$search.'%')
                                ->orWhere('name', 'like', '%'.$search.'%');
                        });
                });
            })
            ->when($filters['action'] ?? null, fn ($query, string $action) => $query->where('action', $action))
            ->when($filters['tenant'] ?? null, function ($query, string $tenant): void {
                if ($tenant === 'central') {
                    $query->whereNull('team_id');

                    return;
                }

                $query->whereHas('tenant', fn ($query) => $query->where('slug', $tenant));
            })
            ->when($filters['actor'] ?? null, function ($query, string $actor): void {
                $query->whereHas('user', function ($query) use ($actor): void {
                    $query->where('email', 'like', '%'.$actor.'%')
                        ->orWhere('name', 'like', '%'.$actor.'%');
                });
            })
            ->when($filters['from'] ?? null, fn ($query, string $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, string $to) => $query->whereDate('created_at', '<=', $to))
            ->latest()
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'actionLabel' => AuditActionLabels::label($log->action),
                'isImpersonation' => str_starts_with($log->action, 'platform.impersonation.'),
                'actor' => $log->user?->name,
                'actorEmail' => $log->user?->email,
                'tenant' => $log->tenant?->name,
                'tenantSlug' => $log->tenant?->slug,
                'target' => $log->tenant === null ? 'Central' : $log->tenant->name,
                'properties' => $this->safeProperties($log->properties ?? []),
                'createdAt' => $log->created_at?->toIso8601String(),
            ]);

        return Inertia::render('platform/audit-logs/index', [
            'logs' => $logs,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'action' => $filters['action'] ?? '',
                'tenant' => $filters['tenant'] ?? '',
                'actor' => $filters['actor'] ?? '',
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
            ],
            'actions' => AuditLog::query()
                ->withoutTenantScope()
                ->select('action')
                ->distinct()
                ->orderBy('action')
                ->pluck('action')
                ->values(),
            'tenants' => Team::query()
                ->orderBy('name')
                ->get(['name', 'slug'])
                ->map(fn (Team $team) => [
                    'value' => $team->slug,
                    'label' => $team->name,
                ])
                ->values(),
        ]);
    }

    /**
     * Strip secret-looking audit properties before they reach the UI.
     *
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    private function safeProperties(array $properties): array
    {
        $safe = [];

        foreach ($properties as $key => $value) {
            if (preg_match('/password|secret|token|private|credential/i', (string) $key) === 1) {
                continue;
            }

            if (is_array($value)) {
                $safe[$key] = $this->safeProperties($value);

                continue;
            }

            $safe[$key] = $value;
        }

        return $safe;
    }
}
