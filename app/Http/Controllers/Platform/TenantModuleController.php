<?php

namespace App\Http\Controllers\Platform;

use App\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\UpdateTenantModulesRequest;
use App\Models\Team;
use App\Modules\ModuleManager;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class TenantModuleController extends Controller
{
    public function __construct(
        private ModuleManager $modules,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * Update per-tenant module overrides.
     */
    public function update(UpdateTenantModulesRequest $request, Team $team): RedirectResponse
    {
        /** @var array<string, bool> $modules */
        $modules = $request->validated('modules');

        $this->modules->syncTenantOverrides($team, $modules);

        $this->auditLogger->record(
            $request->user(),
            $team,
            'platform.tenant.modules.updated',
            $team,
            ['modules' => $modules],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tenant modules updated.')]);

        return to_route('platform.tenants.show', $team);
    }
}
