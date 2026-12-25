<?php

namespace App\Modules;

use App\Models\Team;
use App\Models\User;
use App\Tenancy\TenantContext;
use Laravel\Pennant\Feature;

class ModuleManager
{
    public function __construct(
        private ModuleRegistry $registry,
        private TenantContext $tenantContext,
    ) {}

    /**
     * Determine whether a module is enabled for the current request.
     */
    public function enabled(string $key): bool
    {
        return $this->enabledFor($this->currentTenant(), $key);
    }

    /**
     * Determine whether a module is globally enabled.
     */
    public function globallyEnabled(string $key): bool
    {
        $module = $this->registry->get($key);

        if ($module === null) {
            return false;
        }

        if ($module->locked()) {
            return true;
        }

        return (bool) config('product.modules.'.$key, $module->enabledByDefault());
    }

    /**
     * Determine whether a module is enabled for the given tenant.
     */
    public function enabledFor(?Team $team, string $key): bool
    {
        if (! $this->globallyEnabled($key)) {
            return false;
        }

        $module = $this->registry->get($key);

        if ($module === null) {
            return false;
        }

        if ($module->locked() || $team === null) {
            return true;
        }

        if (! Feature::for($team)->active($this->featureName($key))) {
            return false;
        }

        return Feature::for($team)->active($this->workspaceFeatureName($key));
    }

    /**
     * Determine whether Central allows a module for the given tenant.
     */
    public function allowedByCentral(?Team $team, string $key): bool
    {
        if (! $this->globallyEnabled($key)) {
            return false;
        }

        $module = $this->registry->get($key);

        if ($module === null) {
            return false;
        }

        if ($module->locked() || $team === null) {
            return true;
        }

        return Feature::for($team)->active($this->featureName($key));
    }

    /**
     * Get the effective module map for the current request.
     *
     * @return array<string, bool>
     */
    public function effectiveModules(): array
    {
        $team = $this->currentTenant();
        $modules = [];

        foreach ($this->registry->keys() as $key) {
            $modules[$key] = $this->enabledFor($team, $key);
        }

        return $modules;
    }

    /**
     * Get Central tenant-detail override state for every module.
     *
     * @return list<array{key: string, name: string, description: string, globallyEnabled: bool, enabled: bool, locked: bool, overridden: bool}>
     */
    public function tenantOverrideState(Team $team): array
    {
        $state = [];

        foreach ($this->registry->all() as $module) {
            $globallyEnabled = $this->globallyEnabled($module->key());
            $locked = $module->locked() || ! $globallyEnabled;

            $state[] = [
                'key' => $module->key(),
                'name' => $module->name(),
                'description' => $module->description(),
                'globallyEnabled' => $globallyEnabled,
                'enabled' => $this->allowedByCentral($team, $module->key()),
                'locked' => $locked,
                'overridden' => $globallyEnabled && ! $module->locked() && ! Feature::for($team)->active($this->featureName($module->key())),
            ];
        }

        return $state;
    }

    /**
     * Persist tenant overrides for globally enabled, unlocked modules.
     *
     * @param  array<string, bool>  $modules
     */
    public function syncTenantOverrides(Team $team, array $modules): void
    {
        foreach ($this->registry->all() as $module) {
            if ($module->locked() || ! $this->globallyEnabled($module->key())) {
                Feature::for($team)->forget($this->featureName($module->key()));

                continue;
            }

            $enabled = $modules[$module->key()] ?? true;

            if ($enabled) {
                Feature::for($team)->forget($this->featureName($module->key()));
            } else {
                Feature::for($team)->deactivate($this->featureName($module->key()));
            }
        }
    }

    /**
     * Workspace-owned module toggle state, limited by Central.
     *
     * @return list<array{key: string, name: string, description: string, allowedByCentral: bool, enabled: bool, locked: bool}>
     */
    public function workspaceModuleState(Team $team): array
    {
        $state = [];

        foreach ($this->registry->all() as $module) {
            if ($module->key() === 'platform') {
                continue;
            }

            $allowedByCentral = $this->allowedByCentral($team, $module->key());
            $locked = $module->locked() || ! $allowedByCentral;

            $state[] = [
                'key' => $module->key(),
                'name' => $module->name(),
                'description' => $module->description(),
                'allowedByCentral' => $allowedByCentral,
                'enabled' => $this->enabledFor($team, $module->key()),
                'locked' => $locked,
            ];
        }

        return $state;
    }

    /**
     * Persist workspace module toggles within Central limits.
     *
     * @param  array<string, bool>  $modules
     */
    public function syncWorkspaceModules(Team $team, array $modules): void
    {
        foreach ($this->registry->all() as $module) {
            $key = $module->key();

            if ($key === 'platform' || $module->locked() || ! $this->allowedByCentral($team, $key)) {
                continue;
            }

            $enabled = $modules[$key] ?? true;

            if ($enabled) {
                Feature::for($team)->activate($this->workspaceFeatureName($key));
            } else {
                Feature::for($team)->deactivate($this->workspaceFeatureName($key));
            }
        }
    }

    /**
     * Pennant feature name for a Central tenant override.
     */
    public function featureName(string $key): string
    {
        return 'module:'.$key;
    }

    /**
     * Pennant feature name for a workspace module toggle.
     */
    public function workspaceFeatureName(string $key): string
    {
        return 'workspace-module:'.$key;
    }

    /**
     * Resolve the tenant whose overrides should apply to this request.
     */
    public function currentTenant(): ?Team
    {
        if ($this->tenantContext->hasTenant()) {
            return $this->tenantContext->tenant();
        }

        if ($this->isPlatformRequest()) {
            return null;
        }

        $user = request()->user();

        if ($user instanceof User) {
            return $user->currentTeam;
        }

        return null;
    }

    /**
     * Determine whether the current request is a Central platform screen.
     */
    private function isPlatformRequest(): bool
    {
        if (! app()->bound('request')) {
            return false;
        }

        $request = request();

        if ($request->route() === null) {
            return false;
        }

        return $request->routeIs('platform.*');
    }
}
