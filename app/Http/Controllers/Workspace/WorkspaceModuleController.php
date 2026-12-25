<?php

namespace App\Http\Controllers\Workspace;

use App\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\UpdateWorkspaceModulesRequest;
use App\Models\Team;
use App\Models\User;
use App\Modules\ModuleManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceModuleController extends Controller
{
    public function __construct(
        private ModuleManager $modules,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * Show workspace module toggles within Central limits.
     */
    public function edit(Request $request, Team $current_team): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);
        abort_unless(
            $user->hasWorkspacePermission($current_team, 'modules.view')
            || $user->hasWorkspacePermission($current_team, 'modules.manage'),
            403,
        );

        return Inertia::render('workspace-modules/edit', [
            'modules' => $this->modules->workspaceModuleState($current_team),
            'canManageModules' => $user->hasWorkspacePermission($current_team, 'modules.manage'),
        ]);
    }

    /**
     * Update workspace module toggles.
     */
    public function update(UpdateWorkspaceModulesRequest $request, Team $current_team): RedirectResponse
    {
        /** @var array<string, bool> $modules */
        $modules = $request->validated('modules');
        $before = collect($this->modules->workspaceModuleState($current_team))
            ->mapWithKeys(fn (array $module) => [$module['key'] => $module['enabled']])
            ->all();

        $this->modules->syncWorkspaceModules($current_team, $modules);

        $this->auditLogger->record($request->user(), $current_team, 'workspace.modules.updated', $current_team, [
            'before' => ['modules' => $before],
            'after' => ['modules' => $modules],
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Workspace modules updated.')]);

        return to_route('workspace-modules.edit', $current_team);
    }
}
