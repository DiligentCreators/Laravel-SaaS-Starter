<?php

namespace App\Http\Controllers\Settings;

use App\Audit\AuditLogger;
use App\Branding\BrandAssetUrls;
use App\Enums\MailDelivery as MailDeliveryMode;
use App\Enums\MailDriver;
use App\Enums\ThemeMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateTeamSettingsRequest;
use App\Http\Requests\Settings\UpdateTeamThemeRequest;
use App\Mail\TeamMailSettings;
use App\Models\Team;
use App\Models\TenantDomain;
use App\Models\WorkspaceWebhook;
use App\Models\WorkspaceWebhookDelivery;
use App\Modules\ModuleManager;
use App\Routing\TenantUrl;
use App\Support\Product;
use App\Theme\ThemePresets;
use App\Theme\ThemeResolver;
use App\Theme\ThemeTokens;
use App\Webhooks\WorkspaceWebhookEvents;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
        private BrandAssetUrls $brandAssets,
        private TenantUrl $tenantUrl,
        private TeamMailSettings $teamMailSettings,
        private WorkspaceWebhookEvents $webhookEvents,
    ) {}

    /**
     * Show tenant settings.
     */
    public function edit(Request $request, Team $current_team): Response
    {
        abort_unless($request->user()->hasWorkspacePermission($current_team, 'settings.view')
            || $request->user()->hasWorkspacePermission($current_team, 'settings.edit'), 403);

        $tab = $request->string('tab')->toString();
        $allowedTabs = ['general', 'appearance', 'mail', 'integrations', 'modules'];

        if (Product::moduleEnabled('domains')) {
            $allowedTabs[] = 'domains';
        }

        if (! in_array($tab, $allowedTabs, true)) {
            $tab = 'general';
        }

        $canEdit = $request->user()->hasWorkspacePermission($current_team, 'settings.edit');

        $current_team->refresh();

        return Inertia::render('tenant-settings/edit', [
            'tab' => $tab,
            'workspace' => [
                'name' => $current_team->name,
                'slug' => $current_team->slug,
                'url' => $this->tenantUrl->to($current_team, ''),
                'logoUrl' => app(BrandAssetUrls::class)->workspaceLogoUrl($current_team),
                'canEditLogo' => $canEdit,
                'canRename' => $request->user()->can('update', $current_team),
            ],
            'mailOverrideAllowed' => $this->teamMailSettings->overridesAllowed(),
            'mail' => [
                'settings' => $this->teamMailSettings->formState($current_team),
                'mailers' => collect(MailDriver::cases())->map(fn (MailDriver $driver) => [
                    'value' => $driver->value,
                    'label' => $driver->label(),
                ])->values(),
                'deliveries' => collect(MailDeliveryMode::cases())->map(fn (MailDeliveryMode $delivery) => [
                    'value' => $delivery->value,
                    'label' => $delivery->label(),
                ])->values(),
                'canEdit' => $canEdit,
            ],
            'webhooks' => WorkspaceWebhook::query()
                ->where('team_id', $current_team->id)
                ->orderBy('id')
                ->get()
                ->map(fn (WorkspaceWebhook $webhook) => [
                    'id' => $webhook->id,
                    'url' => $webhook->url,
                    'description' => $webhook->description,
                    'events' => $webhook->events,
                    'isActive' => $webhook->is_active,
                    'secretLastFour' => $webhook->secret_last_four,
                    'lastDeliveryStatus' => $webhook->last_delivery_status,
                    'lastDeliveryCode' => $webhook->last_delivery_code,
                    'lastDeliveryAt' => $webhook->last_delivery_at?->toIso8601String(),
                    'deliveries' => $webhook->deliveries()
                        ->latest()
                        ->limit(20)
                        ->get()
                        ->map(fn (WorkspaceWebhookDelivery $delivery) => [
                            'id' => $delivery->id,
                            'event' => $delivery->event,
                            'status' => $delivery->status,
                            'responseCode' => $delivery->response_code,
                            'durationMs' => $delivery->duration_ms,
                            'createdAt' => $delivery->created_at?->toIso8601String(),
                        ]),
                ]),
            'webhookEvents' => $this->webhookEvents->options(),
            'revealedWebhookSecret' => $request->session()->get('webhookSecret'),
            'canEditWebhooks' => $canEdit,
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
            'otherWorkspaces' => $request->user()->teams()
                ->where('teams.id', '!=', $current_team->id)
                ->orderBy('name')
                ->get()
                ->map(fn (Team $team) => [
                    'id' => $team->id,
                    'name' => $team->name,
                    'slug' => $team->slug,
                    'themeSource' => $this->themes->allowsWorkspaceOverride()
                        && $team->theme_mode === ThemeMode::Custom
                        ? 'custom'
                        : 'inherit',
                    'accentColor' => $this->themes->accentFor($team),
                    'logoUrl' => $this->brandAssets->workspaceLogoUrl($team),
                ])
                ->values(),
        ]);
    }

    /**
     * Update tenant settings.
     */
    public function update(UpdateTeamSettingsRequest $request, Team $current_team): RedirectResponse
    {
        abort_unless($request->user()->hasWorkspacePermission($current_team, 'settings.edit'), 403);

        $attributes = $request->safe()->only(['timezone', 'locale']);

        if ($request->filled('name') && $request->user()->can('update', $current_team)) {
            Gate::authorize('update', $current_team);
            $slug = $current_team->slug;
            $current_team->forceFill([
                'name' => $request->validated('name'),
                'timezone' => $attributes['timezone'],
                'locale' => $attributes['locale'],
            ])->save();

            if ($current_team->slug !== $slug) {
                $current_team->forceFill(['slug' => $slug])->save();
            }
        } else {
            $current_team->forceFill($attributes)->save();
        }

        $this->auditLogger->record(
            $request->user(),
            $current_team,
            'team.settings.updated',
            $current_team,
            [
                ...$attributes,
                'name' => $current_team->name,
            ],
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

        return to_route('team-settings.edit', [
            'current_team' => $current_team,
            'tab' => 'appearance',
        ]);
    }
}
