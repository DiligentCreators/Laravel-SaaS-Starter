<?php

use App\Http\Middleware\ApplyPlatformSettings;
use App\Http\Middleware\EnsureCentralPrefix;
use App\Http\Middleware\EnsureProductModule;
use App\Http\Middleware\EnsureTenantProductModules;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\InitializeTenantContext;
use App\Http\Middleware\RedirectCanonicalTenantUrl;
use App\Http\Middleware\SetCentralUrlDefaults;
use App\Http\Middleware\SetPermissionsTeamId;
use App\Http\Middleware\SetTeamUrlDefaults;
use App\Http\Responses\AuthenticatedHomePath;
use App\Mail\EmailLogger;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectUsersTo(
            fn (Request $request): string => app(AuthenticatedHomePath::class)($request),
        );

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->validateCsrfTokens(except: [
            'stripe/webhook',
        ]);

        $middleware->web(prepend: [
            ApplyPlatformSettings::class,
            SetCentralUrlDefaults::class,
            InitializeTenantContext::class,
        ]);

        $middleware->api(prepend: [
            ApplyPlatformSettings::class,
            InitializeTenantContext::class,
        ]);

        $middleware->web(append: [
            HandleAppearance::class,
            SetPermissionsTeamId::class,
            RedirectCanonicalTenantUrl::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            SetTeamUrlDefaults::class,
            EnsureTenantProductModules::class,
        ]);

        $middleware->api(append: [
            SetPermissionsTeamId::class,
            EnsureTenantProductModules::class,
        ]);

        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
            'module' => EnsureProductModule::class,
        ]);

        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: EnsureCentralPrefix::class,
        );

        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: EnsureProductModule::class,
        );

        $middleware->appendToPriorityList(
            after: AuthenticatesRequests::class,
            append: EnsureTenantProductModules::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->report(function (Throwable $exception): void {
            app(EmailLogger::class)->markCurrentFailed($exception);
        });
    })->create();
