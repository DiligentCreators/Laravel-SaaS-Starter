<?php

use App\Http\Controllers\Auth\SocialiteController;
use App\Http\Controllers\Billing\StripeWebhookController;
use App\Http\Controllers\Branding\BrandAssetController;
use App\Http\Controllers\Notifications\NotificationController;
use App\Http\Controllers\Platform\AnalyticsController;
use App\Http\Controllers\Platform\AppearanceController;
use App\Http\Controllers\Platform\AuditLogController as PlatformAuditLogController;
use App\Http\Controllers\Platform\BillingController as PlatformBillingController;
use App\Http\Controllers\Platform\BrandingController;
use App\Http\Controllers\Platform\EmailLogController;
use App\Http\Controllers\Platform\ImpersonationController;
use App\Http\Controllers\Platform\MailSettingController;
use App\Http\Controllers\Platform\ModuleCatalogController;
use App\Http\Controllers\Platform\OverviewController;
use App\Http\Controllers\Platform\ProductSettingController;
use App\Http\Controllers\Platform\SettingsController;
use App\Http\Controllers\Platform\TenantController as PlatformTenantController;
use App\Http\Controllers\Platform\TenantModuleController;
use App\Http\Controllers\Platform\UserController as PlatformUserController;
use App\Http\Controllers\Platform\WebPushSettingController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\PublicPageController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Middleware\BindHostTenant;
use App\Http\Middleware\EnsureCentralPrefix;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureTeamMembership;
use App\Http\Middleware\EnsureTenantIsActive;
use App\Routing\CentralPrefix;
use Illuminate\Support\Facades\Route;
use Laravel\Cashier\Http\Middleware\VerifyWebhookSignature;

Route::get('branding/central/{asset}', [BrandAssetController::class, 'central'])
    ->whereIn('asset', ['logo-light', 'logo-dark', 'favicon'])
    ->name('branding.central');
Route::get('branding/workspace/{team}', [BrandAssetController::class, 'workspace'])
    ->whereNumber('team')
    ->name('branding.workspace');

Route::inertia('/', 'welcome')->name('home');
Route::get('privacy', [PublicPageController::class, 'privacy'])->name('privacy');
Route::get('terms', [PublicPageController::class, 'terms'])->name('terms');
Route::get('contact', [PublicPageController::class, 'contact'])->name('contact');
Route::post('contact', [ContactController::class, 'store'])
    ->middleware('throttle:contact')
    ->name('contact.store');

Route::post('stripe/webhook', StripeWebhookController::class)
    ->middleware(VerifyWebhookSignature::class)
    ->name('stripe.webhook');

Route::middleware('guest')->group(function () {
    Route::get('auth/{provider}/redirect', [SocialiteController::class, 'redirect'])
        ->middleware(['module:socialite', 'throttle:10,1'])
        ->name('socialite.redirect');
    Route::get('auth/{provider}/callback', [SocialiteController::class, 'callback'])
        ->middleware(['module:socialite', 'throttle:10,1'])
        ->name('socialite.callback');
});

$tenantMiddleware = ['auth', 'verified', EnsureTeamMembership::class, EnsureTenantIsActive::class];

Route::middleware([BindHostTenant::class, ...$tenantMiddleware])
    ->as('host.')
    ->group(base_path('routes/tenant.php'));

Route::middleware([EnsureCentralPrefix::class, 'auth', 'verified', 'module:platform', EnsurePlatformAdmin::class])
    ->prefix('{central_prefix}')
    ->where(['central_prefix' => app(CentralPrefix::class)->routePattern()])
    ->name('platform.')
    ->group(function () {
        Route::get('/', OverviewController::class)->name('overview');
        Route::get('settings', [SettingsController::class, 'index'])->name('settings');
        Route::get('modules', [ModuleCatalogController::class, 'index'])->name('modules.index');
        Route::put('modules', [ModuleCatalogController::class, 'update'])->name('modules.update');
        Route::get('users', [PlatformUserController::class, 'index'])->name('users.index');
        Route::get('analytics', AnalyticsController::class)->name('analytics');
        Route::get('tenants', [PlatformTenantController::class, 'index'])->name('tenants.index');
        Route::get('tenants/create', [PlatformTenantController::class, 'create'])->name('tenants.create');
        Route::post('tenants', [PlatformTenantController::class, 'store'])->name('tenants.store');
        Route::get('tenants/{team}', [PlatformTenantController::class, 'show'])->name('tenants.show');
        Route::patch('tenants/{team}/status', [PlatformTenantController::class, 'updateStatus'])->name('tenants.status');
        Route::put('tenants/{team}/modules', [TenantModuleController::class, 'update'])->name('tenants.modules');
        Route::post('tenants/{team}/members/{user}/impersonate', [ImpersonationController::class, 'store'])->name('impersonation.store');
        Route::get('product', [ProductSettingController::class, 'edit'])->name('product.edit');
        Route::put('product', [ProductSettingController::class, 'update'])->name('product.update');
        Route::post('branding/{asset}', [BrandingController::class, 'store'])
            ->whereIn('asset', ['logo-light', 'logo-dark', 'favicon'])
            ->name('branding.store');
        Route::delete('branding/{asset}', [BrandingController::class, 'destroy'])
            ->whereIn('asset', ['logo-light', 'logo-dark', 'favicon'])
            ->name('branding.destroy');
        Route::get('appearance', [AppearanceController::class, 'edit'])->name('appearance.edit');
        Route::put('appearance', [AppearanceController::class, 'update'])->name('appearance.update');
        Route::get('mail', [MailSettingController::class, 'edit'])->name('mail.edit');
        Route::put('mail', [MailSettingController::class, 'update'])->name('mail.update');
        Route::put('mail/workspace-override', [MailSettingController::class, 'updateOverride'])->name('mail.override');
        Route::post('mail/test', [MailSettingController::class, 'test'])
            ->middleware('throttle:mail-test')
            ->name('mail.test');
        Route::get('web-push', [WebPushSettingController::class, 'edit'])->name('web-push.edit');
        Route::put('web-push', [WebPushSettingController::class, 'update'])->name('web-push.update');
        Route::post('web-push/keys', [WebPushSettingController::class, 'generateKeys'])
            ->middleware('throttle:web-push-keys')
            ->name('web-push.keys');
        Route::post('web-push/test', [WebPushSettingController::class, 'test'])
            ->middleware('throttle:web-push-test')
            ->name('web-push.test');
        Route::get('billing', [PlatformBillingController::class, 'index'])->name('billing.index');
        Route::put('billing', [PlatformBillingController::class, 'update'])->name('billing.update');
        Route::post('billing/invoices', [PlatformBillingController::class, 'generateInvoices'])
            ->middleware('throttle:billing-invoices')
            ->name('billing.invoices');
        Route::get('email-logs', [EmailLogController::class, 'index'])->name('email-logs.index');
        Route::get('email-logs/{emailLog}', [EmailLogController::class, 'show'])
            ->whereNumber('emailLog')
            ->name('email-logs.show');
        Route::get('audit-logs', [PlatformAuditLogController::class, 'index'])->name('audit-logs.index');
    });

Route::prefix('{current_team}')
    ->middleware($tenantMiddleware)
    ->group(base_path('routes/tenant.php'));

Route::prefix('t/{current_team}')
    ->middleware($tenantMiddleware)
    ->as('prefixed.')
    ->group(base_path('routes/tenant.php'));

Route::middleware(['auth', 'verified', 'module:notifications'])->group(function () {
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('push-subscriptions', [PushSubscriptionController::class, 'store'])
        ->middleware('throttle:push-subscriptions')
        ->name('push-subscriptions.store');
    Route::delete('push-subscriptions', [PushSubscriptionController::class, 'destroy'])
        ->middleware('throttle:push-subscriptions')
        ->name('push-subscriptions.destroy');
});

Route::middleware(['auth'])->group(function () {
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
});

Route::middleware(['auth'])->group(function () {
    Route::delete('impersonation', [ImpersonationController::class, 'destroy'])->name('impersonation.destroy');
});

require __DIR__.'/settings.php';
