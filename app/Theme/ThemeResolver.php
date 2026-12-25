<?php

namespace App\Theme;

use App\Enums\ThemeMode;
use App\Models\Team;
use App\Modules\ModuleManager;
use App\Product\ProductSettings;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;

class ThemeResolver
{
    public function __construct(
        private ProductSettings $productSettings,
        private ThemeTokens $tokens,
        private ThemePresets $presets,
        private TenantContext $tenantContext,
        private ModuleManager $modules,
    ) {}

    /**
     * Resolve the theme for the current request.
     *
     * @return array{source: string, preset: string, allowWorkspaceOverride: bool, light: array<string, mixed>, dark: array<string, mixed>, stored: array<string, mixed>}
     */
    public function resolve(?Request $request = null): array
    {
        $request ??= request();
        $central = $this->centralTheme();
        $allowOverride = $this->allowsWorkspaceOverride();

        if ($this->usesCentralTheme($request)) {
            return $this->payload('central', $central, $allowOverride, $central);
        }

        $workspace = $this->workspace();

        if (
            $allowOverride
            && $workspace !== null
            && $workspace->theme_mode === ThemeMode::Custom
            && is_array($workspace->theme)
        ) {
            $merged = $this->tokens->merge($central, $workspace->theme);

            return $this->payload('workspace', $merged, $allowOverride, $central);
        }

        return $this->payload('central', $central, $allowOverride, $central);
    }

    /**
     * Resolve a workspace theme for switcher accents.
     */
    public function accentFor(Team $team): string
    {
        $central = $this->centralTheme();

        if (
            $this->allowsWorkspaceOverride()
            && $team->theme_mode === ThemeMode::Custom
            && is_array($team->theme)
        ) {
            $merged = $this->tokens->merge($central, $team->theme);

            return $this->tokens->resolve($merged)['light']['primary'];
        }

        return $this->tokens->resolve($central)['light']['primary'];
    }

    /**
     * Get the stored or default Central theme.
     *
     * @return array{preset: string, light: array{primary: string, accent: string, canvas: string, sidebar: string}, dark: array{primary: string, accent: string, canvas: string, sidebar: string}}
     */
    public function centralTheme(): array
    {
        $settings = $this->productSettings->current();
        $theme = is_array($settings?->theme) ? $settings->theme : null;

        return $this->tokens->normalize($theme ?? $this->presets->defaults());
    }

    /**
     * Determine whether workspaces may apply a custom theme.
     */
    public function allowsWorkspaceOverride(): bool
    {
        $settings = $this->productSettings->current();

        if ($settings === null) {
            return true;
        }

        return (bool) $settings->allow_workspace_theme_override;
    }

    /**
     * Count inheriting and custom workspaces for the appearance form.
     *
     * @return array{inherit: int, custom: int}
     */
    public function cascadeCounts(): array
    {
        return [
            'inherit' => Team::query()->where('theme_mode', ThemeMode::Inherit)->count(),
            'custom' => Team::query()->where('theme_mode', ThemeMode::Custom)->count(),
        ];
    }

    /**
     * Central and public pages always use the Central theme.
     */
    private function usesCentralTheme(Request $request): bool
    {
        if ($request->route()?->named('platform.*')) {
            return true;
        }

        if ($this->isPublicOrAuthRequest($request)) {
            return true;
        }

        if ($this->tenantContext->hasTenant()) {
            return false;
        }

        $user = $request->user();

        if ($user === null) {
            return true;
        }

        return $user->isPlatformAdmin() && $user->currentTeam === null;
    }

    /**
     * Public and authentication screens always use the Central theme.
     */
    private function isPublicOrAuthRequest(Request $request): bool
    {
        $route = $request->route();

        if ($route === null) {
            return $request->user() === null;
        }

        return $route->named([
            'home',
            'privacy',
            'terms',
            'contact',
            'contact.store',
            'login',
            'login.store',
            'register',
            'register.store',
            'password.request',
            'password.email',
            'password.reset',
            'password.update',
            'password.confirm',
            'password.confirmation',
            'verification.notice',
            'verification.verify',
            'verification.send',
            'two-factor.login',
            'two-factor.login.store',
            'socialite.redirect',
            'socialite.callback',
            'passkey.login',
            'passkey.login-options',
        ]);
    }

    /**
     * Resolve the workspace whose theme should apply.
     */
    private function workspace(): ?Team
    {
        if ($this->tenantContext->hasTenant()) {
            return $this->tenantContext->tenant();
        }

        return $this->modules->currentTenant();
    }

    /**
     * Build the shared theme payload.
     *
     * @param  array{preset: string, light: array{primary: string, accent: string, canvas: string, sidebar: string}, dark: array{primary: string, accent: string, canvas: string, sidebar: string}}  $theme
     * @param  array{preset: string, light: array{primary: string, accent: string, canvas: string, sidebar: string}, dark: array{primary: string, accent: string, canvas: string, sidebar: string}}  $storedCentral
     * @return array{source: string, preset: string, allowWorkspaceOverride: bool, light: array<string, mixed>, dark: array<string, mixed>, stored: array<string, mixed>}
     */
    private function payload(string $source, array $theme, bool $allowOverride, array $storedCentral): array
    {
        $resolved = $this->tokens->resolve($theme);

        return [
            'source' => $source,
            'preset' => $resolved['preset'],
            'allowWorkspaceOverride' => $allowOverride,
            'light' => $resolved['light'],
            'dark' => $resolved['dark'],
            'stored' => $storedCentral,
        ];
    }
}
