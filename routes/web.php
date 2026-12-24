<?php

use App\Http\Controllers\Audit\AuditLogController;
use App\Http\Controllers\Auth\SocialiteController;
use App\Http\Controllers\Billing\BillingController;
use App\Http\Controllers\Billing\StripeWebhookController;
use App\Http\Controllers\Branches\BranchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Domains\TenantDomainController;
use App\Http\Controllers\EmailLogs\EmailLogController as TenantEmailLogController;
use App\Http\Controllers\Files\StoredFileController;
use App\Http\Controllers\Notifications\NotificationController;
use App\Http\Controllers\Platform\AuditLogController as PlatformAuditLogController;
use App\Http\Controllers\Platform\EmailLogController;
use App\Http\Controllers\Platform\ImpersonationController;
use App\Http\Controllers\Platform\MailSettingController;
use App\Http\Controllers\Platform\OverviewController;
use App\Http\Controllers\Platform\ProductSettingController;
use App\Http\Controllers\Platform\TenantController as PlatformTenantController;
use App\Http\Controllers\Platform\TenantModuleController;
use App\Http\Controllers\Platform\WebPushSettingController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\PublicPageController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\Settings\TeamSettingsController;
use App\Http\Controllers\Support\SupportRequestController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureTeamMembership;
use App\Http\Middleware\EnsureTenantIsActive;
use Illuminate\Support\Facades\Route;
use Laravel\Cashier\Http\Middleware\VerifyWebhookSignature;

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

Route::middleware(['auth', 'verified', 'module:platform', EnsurePlatformAdmin::class])
    ->prefix('platform')
    ->name('platform.')
    ->group(function () {
        Route::get('/', OverviewController::class)->name('overview');
        Route::get('tenants', [PlatformTenantController::class, 'index'])->name('tenants.index');
        Route::get('tenants/create', [PlatformTenantController::class, 'create'])->name('tenants.create');
        Route::post('tenants', [PlatformTenantController::class, 'store'])->name('tenants.store');
        Route::get('tenants/{team}', [PlatformTenantController::class, 'show'])->name('tenants.show');
        Route::patch('tenants/{team}/status', [PlatformTenantController::class, 'updateStatus'])->name('tenants.status');
        Route::put('tenants/{team}/modules', [TenantModuleController::class, 'update'])->name('tenants.modules');
        Route::post('tenants/{team}/members/{user}/impersonate', [ImpersonationController::class, 'store'])->name('impersonation.store');
        Route::get('product', [ProductSettingController::class, 'edit'])->name('product.edit');
        Route::put('product', [ProductSettingController::class, 'update'])->name('product.update');
        Route::get('mail', [MailSettingController::class, 'edit'])->name('mail.edit');
        Route::put('mail', [MailSettingController::class, 'update'])->name('mail.update');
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
        Route::get('email-logs', [EmailLogController::class, 'index'])->name('email-logs.index');
        Route::get('email-logs/{emailLog}', [EmailLogController::class, 'show'])
            ->whereNumber('emailLog')
            ->name('email-logs.show');
        Route::get('audit-logs', [PlatformAuditLogController::class, 'index'])->name('audit-logs.index');
    });

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class, EnsureTenantIsActive::class])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');

        Route::middleware('module:billing')->group(function () {
            Route::get('billing', [BillingController::class, 'show'])->name('billing.show');
            Route::post('billing/checkout', [BillingController::class, 'checkout'])->name('billing.checkout');
        });

        Route::get('audit', [AuditLogController::class, 'index'])
            ->middleware('module:audit')
            ->name('audit.index');

        Route::get('email-logs', [TenantEmailLogController::class, 'index'])->name('email-logs.index');
        Route::get('email-logs/{emailLog}', [TenantEmailLogController::class, 'show'])
            ->whereNumber('emailLog')
            ->name('email-logs.show');

        Route::middleware('module:files')->group(function () {
            Route::get('files', [StoredFileController::class, 'index'])->name('files.index');
            Route::post('files', [StoredFileController::class, 'store'])->name('files.store');
            Route::get('files/{file}/download', [StoredFileController::class, 'download'])->name('files.download');
            Route::delete('files/{file}', [StoredFileController::class, 'destroy'])->name('files.destroy');
        });

        Route::get('team-settings', [TeamSettingsController::class, 'edit'])->name('team-settings.edit');
        Route::patch('team-settings', [TeamSettingsController::class, 'update'])->name('team-settings.update');

        Route::middleware('module:domains')->group(function () {
            Route::post('domains', [TenantDomainController::class, 'store'])->name('domains.store');
            Route::post('domains/{domain}/verify', [TenantDomainController::class, 'verify'])->name('domains.verify');
            Route::delete('domains/{domain}', [TenantDomainController::class, 'destroy'])->name('domains.destroy');
        });

        Route::middleware('module:support')->group(function () {
            Route::get('support', [SupportRequestController::class, 'index'])->name('support.index');
            Route::post('support', [SupportRequestController::class, 'store'])->name('support.store');
        });

        Route::middleware('module:branches')->group(function () {
            Route::get('branches', [BranchController::class, 'index'])->name('branches.index');
            Route::post('branches', [BranchController::class, 'store'])->name('branches.store');
            Route::get('branches/{branch}', [BranchController::class, 'show'])->name('branches.show');
            Route::patch('branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
            Route::delete('branches/{branch}', [BranchController::class, 'destroy'])->name('branches.destroy');
            Route::post('branches/{branch}/members', [BranchController::class, 'assignMember'])->name('branches.members.store');
            Route::delete('branches/{branch}/members/{user}', [BranchController::class, 'removeMember'])->name('branches.members.destroy');
        });
    });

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
