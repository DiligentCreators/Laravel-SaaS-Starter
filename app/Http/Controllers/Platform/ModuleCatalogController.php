<?php

namespace App\Http\Controllers\Platform;

use App\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Modules\ModuleManager;
use App\Product\ApplyProductSettings;
use App\Product\ProductSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ModuleCatalogController extends Controller
{
    public function __construct(
        private ProductSettings $productSettings,
        private ApplyProductSettings $applyProductSettings,
        private ModuleManager $modules,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * Show the global module catalog.
     */
    public function index(): Response
    {
        $state = $this->productSettings->formState();
        $options = $this->productSettings->moduleOptions();
        $workspaceCount = Team::query()->count();

        $catalog = collect($options)->map(function (array $module) use ($state, $workspaceCount) {
            $enabled = (bool) ($state['modules'][$module['key']] ?? false);
            $active = 0;

            if ($enabled) {
                $active = Team::query()->get()->filter(
                    fn (Team $team): bool => $this->modules->enabledFor($team, $module['key']),
                )->count();
            }

            return [
                ...$module,
                'enabled' => $enabled,
                'activeWorkspaces' => $active,
                'workspaceCount' => $workspaceCount,
            ];
        })->values();

        return Inertia::render('platform/modules/index', [
            'modules' => $catalog,
            'settings' => $state,
        ]);
    }

    /**
     * Persist global module availability without changing other product settings.
     */
    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isPlatformAdmin(), 404);

        $current = $this->productSettings->formState();
        $modules = collect($this->productSettings->moduleKeys())
            ->mapWithKeys(fn (string $key) => [
                $key => $request->boolean('modules.'.$key),
            ])
            ->all();
        $modules['platform'] = true;

        $settings = $this->productSettings->save([
            'product_name' => $current['product_name'],
            'central_prefix' => $current['central_prefix'],
            'identification' => $current['identification'],
            'central_domain' => $current['central_domain'],
            'domain_verification_prefix' => $current['domain_verification_prefix'],
            'modules' => $modules,
            'support_address' => $current['support_address'],
            'sms_driver' => $current['sms_driver'],
            'sms_from' => $current['sms_from'],
            'google_client_id' => $current['google_client_id'],
            'google_redirect_uri' => $current['google_redirect_uri'],
            'github_client_id' => $current['github_client_id'],
            'github_redirect_uri' => $current['github_redirect_uri'],
            'cashier_currency' => $current['cashier_currency'],
            'reverb_app_id' => $current['reverb_app_id'],
            'reverb_app_key' => $current['reverb_app_key'],
            'reverb_host' => $current['reverb_host'],
            'reverb_port' => $current['reverb_port'],
            'reverb_scheme' => $current['reverb_scheme'],
            'demo_enabled' => $current['demo_enabled'],
        ]);

        $this->applyProductSettings->apply();

        $this->auditLogger->record(
            $request->user(),
            null,
            'platform.modules.updated',
            $settings,
            ['modules' => $settings->modules],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Modules saved.')]);

        return to_route('platform.modules.index');
    }
}
