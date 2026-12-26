<?php

namespace App\Http\Controllers\Audit;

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
     * Display audit events for the current team.
     */
    public function index(Request $request, Team $current_team): Response
    {
        abort_unless($request->user()->hasWorkspacePermission($current_team, 'audit.view'), 403);

        $logs = AuditLog::query()
            ->with('user')
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'actionLabel' => AuditActionLabels::label($log->action),
                'actor' => $log->user?->name,
                'target' => $current_team->name,
                'createdAt' => $log->created_at?->toISOString(),
            ]);

        return Inertia::render('audit/index', [
            'logs' => $logs,
        ]);
    }
}
