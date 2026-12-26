<?php

namespace App\Providers;

use App\Billing\PaymentProvider;
use App\Billing\StripePaymentProvider;
use App\Domains\Contracts\DnsRecordLookup;
use App\Domains\PhpDnsRecordLookup;
use App\Mail\ApplyMailSettings;
use App\Mail\RejectedWorkspaceMailTransport;
use App\Models\Membership;
use App\Models\Team;
use App\Modules\ModuleManager;
use App\Modules\ModuleRegistry;
use App\Notifications\Channels\WorkspaceAwareMailChannel;
use App\Permissions\PermissionRegistry;
use App\Permissions\WorkspaceAccess;
use App\Permissions\WorkspaceRoleManager;
use App\Product\ApplyProductSettings;
use App\Routing\CentralPrefix;
use App\Sms\Contracts\SmsSender;
use App\Sms\LogSmsSender;
use App\Support\Contracts\HostAddressResolver;
use App\Support\PhpHostAddressResolver;
use App\Tenancy\TenantContext;
use App\WebPush\ApplyWebPushSettings;
use App\WebPush\WebPushSettings;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Channels\MailChannel;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Cashier\Cashier;
use Laravel\Pennant\Feature;
use NotificationChannels\WebPush\WebPushChannel;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
        $this->app->singleton(ModuleRegistry::class);
        $this->app->singleton(ModuleManager::class);
        $this->app->singleton(PermissionRegistry::class);
        $this->app->singleton(WorkspaceRoleManager::class);
        $this->app->singleton(WorkspaceAccess::class);
        $this->app->bind(PaymentProvider::class, StripePaymentProvider::class);
        $this->app->bind(DnsRecordLookup::class, PhpDnsRecordLookup::class);
        $this->app->bind(SmsSender::class, LogSmsSender::class);
        $this->app->bind(HostAddressResolver::class, PhpHostAddressResolver::class);
        $this->app->bind(MailChannel::class, WorkspaceAwareMailChannel::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Cashier::useCustomerModel(Team::class);
        Cashier::ignoreRoutes();

        Mail::extend(
            RejectedWorkspaceMailTransport::NAME,
            fn (): RejectedWorkspaceMailTransport => new RejectedWorkspaceMailTransport,
        );

        $this->configureDefaults();
        $this->configureTenantQueueContext();
        $this->configureRateLimiting();
        $this->configurePlatformSettings();
        $this->configureModuleFeatures();
        $this->configureWorkspaceRoles();
    }

    /**
     * Seed workspace roles and keep Spatie assignments in sync with memberships.
     */
    protected function configureWorkspaceRoles(): void
    {
        Team::created(function (Team $team): void {
            app(WorkspaceRoleManager::class)->ensureForTeam($team);
        });

        Membership::created(function (Membership $membership): void {
            app(WorkspaceRoleManager::class)->syncMembership($membership);
        });

        Membership::updated(function (Membership $membership): void {
            if ($membership->wasChanged('role')) {
                app(WorkspaceRoleManager::class)->syncMembership($membership);
            }
        });

        Membership::deleted(function (Membership $membership): void {
            app(WorkspaceRoleManager::class)->forgetMembership($membership);
        });
    }

    /**
     * Define Pennant features used for per-tenant module overrides.
     */
    protected function configureModuleFeatures(): void
    {
        foreach (app(ModuleRegistry::class)->keys() as $key) {
            Feature::define('module:'.$key, fn (): bool => true);
            Feature::define('workspace-module:'.$key, fn (): bool => true);
        }
    }

    /**
     * Apply platform product and mail settings for HTTP requests and queued work.
     */
    protected function configurePlatformSettings(): void
    {
        app(ApplyProductSettings::class)->apply();
        app(ApplyMailSettings::class)->apply();
        app(ApplyWebPushSettings::class)->apply();

        URL::defaults([
            'central_prefix' => app(CentralPrefix::class)->current(),
        ]);

        Queue::before(function (): void {
            app(ApplyProductSettings::class)->apply();
            app(ApplyMailSettings::class)->apply();
            app(ApplyWebPushSettings::class)->apply();
        });

        Event::listen(function (NotificationSending $event): bool {
            if ($event->channel !== WebPushChannel::class) {
                return true;
            }

            return app(WebPushSettings::class)->isReady();
        });
    }

    /**
     * Configure API and token issuance rate limits.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('api-tokens', function (Request $request) {
            return Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip());
        });

        RateLimiter::for('mail-test', function (Request $request) {
            return Limit::perMinute(5)->by((string) $request->user()?->id);
        });

        RateLimiter::for('web-push-keys', function (Request $request) {
            return Limit::perMinute(5)->by((string) $request->user()?->id);
        });

        RateLimiter::for('web-push-test', function (Request $request) {
            return Limit::perMinute(5)->by((string) $request->user()?->id);
        });

        RateLimiter::for('push-subscriptions', function (Request $request) {
            return Limit::perMinute(10)->by((string) $request->user()?->id);
        });

        RateLimiter::for('invitation-resend', function (Request $request) {
            return Limit::perMinute(5)->by((string) $request->user()?->id.'|'.$request->route('invitation'));
        });

        RateLimiter::for('contact', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('billing-invoices', function (Request $request) {
            return Limit::perMinute(5)->by((string) $request->user()?->id);
        });

        RateLimiter::for('webhook-test', function (Request $request) {
            return Limit::perMinute(10)->by((string) $request->user()?->id);
        });
    }

    /**
     * Persist and restore tenant context around queued work.
     */
    protected function configureTenantQueueContext(): void
    {
        Queue::createPayloadUsing(function (): array {
            return [
                'tenant_id' => app(TenantContext::class)->id(),
            ];
        });

        Queue::before(function (JobProcessing $event): void {
            $context = app(TenantContext::class);
            $context->push();
            $context->clear();
            $context->requireIsolation();

            $tenantId = Context::get('tenant_id') ?? ($event->job->payload()['tenant_id'] ?? null);

            if (! is_numeric($tenantId)) {
                setPermissionsTeamId(null);

                return;
            }

            $team = Team::query()->find((int) $tenantId);

            if ($team !== null) {
                $context->set($team);
                setPermissionsTeamId($team->id);
            } else {
                setPermissionsTeamId(null);
            }
        });

        Queue::after(function (JobProcessed $event): void {
            app(TenantContext::class)->pop();
            setPermissionsTeamId(app(TenantContext::class)->id());
        });

        Queue::failing(function (JobFailed $event): void {
            app(TenantContext::class)->pop();
            setPermissionsTeamId(app(TenantContext::class)->id());
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
