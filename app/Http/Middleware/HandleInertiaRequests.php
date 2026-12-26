<?php

namespace App\Http\Middleware;

use App\Branding\BrandAssetUrls;
use App\Permissions\WorkspaceAccess;
use App\Routing\CentralPrefix;
use App\Routing\CentralUrl;
use App\Support\Product;
use App\Tenancy\TenantContext;
use App\Theme\ThemeCss;
use App\Theme\ThemeResolver;
use App\WebPush\WebPushSettings;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $shell = $this->resolveShell($request);
        $isPublicShell = $shell === 'public';

        $shared = [
            ...parent::share($request),
            'name' => config('product.name', config('app.name')),
            'product' => Product::shared(),
            'moduleFlags' => Product::modules(),
            'auth' => [
                'user' => $user,
                'permissions' => $isPublicShell
                    ? []
                    : fn () => $user === null
                        ? []
                        : app(WorkspaceAccess::class)->keys(
                            $user,
                            app(TenantContext::class)->tenant() ?? $user->currentTeam,
                        ),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'currentTeam' => fn () => $user?->currentTeam ? $user->toUserTeam($user->currentTeam) : null,
            'teams' => fn () => $user?->toUserTeams(includeCurrent: true) ?? [],
            'unreadNotifications' => fn () => $user?->unreadNotifications()->count() ?? 0,
            'isPlatformAdmin' => fn () => $user?->isPlatformAdmin() ?? false,
            'impersonating' => fn () => $request->session()->has('impersonator_id'),
            'webPush' => fn () => app(WebPushSettings::class)->browserState(),
            'theme' => fn () => $this->sharedTheme($request),
            'app' => fn () => app(BrandAssetUrls::class)->shared(),
            'shell' => $shell,
            'navigation' => fn () => $this->navigation($request, $shell),
        ];

        if ($user?->isPlatformAdmin()) {
            $shared['central'] = [
                'prefix' => app(CentralPrefix::class)->current(),
                'url' => app(CentralUrl::class)->to(),
                'routingMode' => Product::identification()->value,
            ];
        }

        return $shared;
    }

    /**
     * Identify the active shell for the current request.
     */
    private function resolveShell(Request $request): string
    {
        if ($request->routeIs('platform.*')) {
            return 'central';
        }

        if ($request->routeIs([
            'home',
            'privacy',
            'terms',
            'contact',
            'login',
            'register',
            'password.request',
            'password.reset',
            'password.confirm',
            'verification.notice',
            'two-factor.login',
        ]) || $request->user() === null) {
            return 'public';
        }

        return 'tenant';
    }

    /**
     * Share permission-filtered navigation for the active shell.
     *
     * @return array<string, mixed>
     */
    private function navigation(Request $request, string $shell): array
    {
        $user = $request->user();

        if ($shell === 'public') {
            return [
                'shell' => 'public',
                'showWorkspaceSwitcher' => false,
            ];
        }

        return [
            'shell' => $shell,
            'showWorkspaceSwitcher' => $shell === 'tenant' && $user !== null,
            'isPlatformAdmin' => $user?->isPlatformAdmin() ?? false,
        ];
    }

    /**
     * Share the resolved theme and generated CSS for client-side updates.
     *
     * @return array<string, mixed>
     */
    private function sharedTheme(Request $request): array
    {
        $theme = app(ThemeResolver::class)->resolve($request);

        return [
            ...$theme,
            'css' => app(ThemeCss::class)->render($theme),
        ];
    }
}
