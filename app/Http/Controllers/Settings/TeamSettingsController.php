<?php

namespace App\Http\Controllers\Settings;

use App\Audit\AuditLogger;
use App\Enums\ThemeMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateTeamSettingsRequest;
use App\Http\Requests\Settings\UpdateTeamThemeRequest;
use App\Models\Team;
use App\Models\TenantDomain;
use App\Modules\ModuleManager;
use App\Support\Product;
use App\Theme\ThemePresets;
use App\Theme\ThemeResolver;
use App\Theme\ThemeTokens;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeamSettingsController extends Controller
{
    public function __construct(
        private AuditLogger $auditLogger,
        private ThemeResolver $themes,
        private ThemeTokens $tokens,
        private ThemePresets $presets,
        private ModuleManager $modules,
    ) {}

    /**
     * Show tenant settings.
     */
    public function edit(Request $request, Team $current_team): Response
    {
        abort_unless($request->user()->hasWorkspacePermission($current_team, 'settings.view')
            || $request->user()->hasWorkspacePermission($current_team, 'settings.edit'), 403);

        $tab = $request->string('tab')->toString();
        $allowedTabs = ['general', 'appearance', 'modules'];

        if (Product::moduleEnabled('domains')) {
            $allowedTabs[] = 'domains';
        }

        if (! in_array($tab, $allowedTabs, true)) {
            $tab = 'general';
        }

        return Inertia::render('tenant-settings/edit', [
            'tab' => $tab,
            'workspace' => [
                'name' => $current_team->name,
                'slug' => $current_team->slug,
            ],
            'modules' => $this->modules->workspaceModuleState($current_team),
            'canManageModules' => $request->user()->hasWorkspacePermission($current_team, 'modules.manage'),
            'settings' => [
                'timezone' => $current_team->timezone,
                'locale' => $current_team->locale,
            ],
            'timezones' => DateTimeZone::listIdentifiers(),
            'locales' => [
                ['value' => 'en', 'label' => 'English'],
                ['value' => 'ur', 'label' => 'Urdu'],
            ],
            'domainsEnabled' => Product::moduleEnabled('domains'),
            'domains' => Product::moduleEnabled('domains')
                ? $current_team->domains()
                    ->orderBy('hostname')
                    ->get()
                    ->map(fn (TenantDomain $domain) => [
                        'id' => $domain->id,
                        'hostname' => $domain->hostname,
                        'type' => $domain->type->value,
                        'verified' => $domain->isVerified(),
                        'verificationHost' => $domain->verificationHost(),
                        'verificationValue' => $domain->verificationValue(),
                    ])
                : [],
            'theme' => [
                'mode' => $current_team->theme_mode->value,
                'stored' => $current_team->theme,
                'central' => $this->themes->centralTheme(),
                'allowOverride' => $this->themes->allowsWorkspaceOverride(),
                'canEdit' => $request->user()->hasWorkspacePermission($current_team, 'settings.edit'),
            ],
            'presets' => $this->presets->options(),
        ]);
    }

    /**
     * Update tenant settings.
     */
    public function update(UpdateTeamSettingsRequest $request, Team $current_team): RedirectResponse
    {
        abort_unless($request->user()->hasWorkspacePermission($current_team, 'settings.edit'), 403);

        $current_team->forceFill($request->safe()->only(['timezone', 'locale']))->save();

        $this->auditLogger->record(
            $request->user(),
            $current_team,
            'team.settings.updated',
            $current_team,
            $request->safe()->only(['timezone', 'locale']),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Team settings updated.')]);

        return to_route('team-settings.edit', $current_team);
    }

    /**
     * Update the workspace theme override.
     */
    public function updateTheme(UpdateTeamThemeRequest $request, Team $current_team): RedirectResponse
    {
        abort_unless($request->user()->hasWorkspacePermission($current_team, 'settings.edit'), 403);
        abort_unless($this->themes->allowsWorkspaceOverride(), 403);

        $mode = ThemeMode::from($request->validated('theme_mode'));
        $theme = $mode === ThemeMode::Custom
            ? $this->tokens->fromInput($request->safe()->all(), false)
            : $current_team->theme;

        $current_team->forceFill([
            'theme_mode' => $mode,
            'theme' => $theme,
        ])->save();

        $this->auditLogger->record(
            $request->user(),
            $current_team,
            'team.theme.updated',
            $current_team,
            [
                'theme_mode' => $mode->value,
                'theme' => $current_team->theme,
            ],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Workspace theme saved.')]);

        return to_route('team-settings.edit', $current_team);
    }
}
