<?php

namespace App\Http\Controllers\Settings;

use App\Audit\AuditLogger;
use App\Branding\BrandAssets;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreTeamLogoRequest;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TeamBrandingController extends Controller
{
    public function __construct(
        private BrandAssets $assets,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * Store the current workspace logo.
     */
    public function store(StoreTeamLogoRequest $request, Team $current_team): RedirectResponse
    {
        $previous = $current_team->logo_path;
        $path = $this->assets->store(
            $request->file('file'),
            $this->assets->workspaceDirectory($current_team->id),
        );

        $current_team->forceFill(['logo_path' => $path])->save();
        $this->assets->delete(is_string($previous) ? $previous : null);

        $this->auditLogger->record(
            $request->user(),
            $current_team,
            'team.logo.updated',
            $current_team,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Workspace logo saved.')]);

        return to_route('team-settings.edit', ['current_team' => $current_team, 'tab' => 'appearance']);
    }

    /**
     * Remove the current workspace logo.
     */
    public function destroy(Request $request, Team $current_team): RedirectResponse
    {
        abort_unless($request->user()?->hasWorkspacePermission($current_team, 'settings.edit'), 403);

        $previous = $current_team->logo_path;
        $current_team->forceFill(['logo_path' => null])->save();
        $this->assets->delete(is_string($previous) ? $previous : null);

        $this->auditLogger->record(
            $request->user(),
            $current_team,
            'team.logo.removed',
            $current_team,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Workspace logo removed.')]);

        return to_route('team-settings.edit', ['current_team' => $current_team, 'tab' => 'appearance']);
    }
}
