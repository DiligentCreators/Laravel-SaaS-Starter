<?php

use App\Http\Controllers\Audit\AuditLogController;
use App\Http\Controllers\Billing\BillingController;
use App\Http\Controllers\Billing\StripeWebhookController;
use App\Http\Controllers\Branches\BranchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Files\StoredFileController;
use App\Http\Controllers\Notifications\NotificationController;
use App\Http\Controllers\Platform\ImpersonationController;
use App\Http\Controllers\Platform\TenantController as PlatformTenantController;
use App\Http\Controllers\Settings\TeamSettingsController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureTeamMembership;
use App\Http\Middleware\EnsureTenantIsActive;
use Illuminate\Support\Facades\Route;
use Laravel\Cashier\Http\Middleware\VerifyWebhookSignature;

Route::inertia('/', 'welcome')->name('home');

Route::post('stripe/webhook', StripeWebhookController::class)
    ->middleware(VerifyWebhookSignature::class)
    ->name('stripe.webhook');

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class, EnsureTenantIsActive::class])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');
        Route::get('billing', [BillingController::class, 'show'])->name('billing.show');
        Route::post('billing/checkout', [BillingController::class, 'checkout'])->name('billing.checkout');
        Route::get('audit', [AuditLogController::class, 'index'])->name('audit.index');
        Route::get('files', [StoredFileController::class, 'index'])->name('files.index');
        Route::post('files', [StoredFileController::class, 'store'])->name('files.store');
        Route::get('files/{file}/download', [StoredFileController::class, 'download'])->name('files.download');
        Route::delete('files/{file}', [StoredFileController::class, 'destroy'])->name('files.destroy');
        Route::get('team-settings', [TeamSettingsController::class, 'edit'])->name('team-settings.edit');
        Route::patch('team-settings', [TeamSettingsController::class, 'update'])->name('team-settings.update');

        Route::get('branches', [BranchController::class, 'index'])->name('branches.index');
        Route::post('branches', [BranchController::class, 'store'])->name('branches.store');
        Route::get('branches/{branch}', [BranchController::class, 'show'])->name('branches.show');
        Route::patch('branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
        Route::delete('branches/{branch}', [BranchController::class, 'destroy'])->name('branches.destroy');
        Route::post('branches/{branch}/members', [BranchController::class, 'assignMember'])->name('branches.members.store');
        Route::delete('branches/{branch}/members/{user}', [BranchController::class, 'removeMember'])->name('branches.members.destroy');
    });

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
});

Route::middleware(['auth'])->group(function () {
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
});

Route::middleware(['auth', 'verified', EnsurePlatformAdmin::class])
    ->prefix('platform')
    ->name('platform.')
    ->group(function () {
        Route::get('tenants', [PlatformTenantController::class, 'index'])->name('tenants.index');
        Route::get('tenants/{team}', [PlatformTenantController::class, 'show'])->name('tenants.show');
        Route::patch('tenants/{team}/status', [PlatformTenantController::class, 'updateStatus'])->name('tenants.status');
        Route::post('tenants/{team}/members/{user}/impersonate', [ImpersonationController::class, 'store'])->name('impersonation.store');
    });

Route::middleware(['auth'])->group(function () {
    Route::delete('impersonation', [ImpersonationController::class, 'destroy'])->name('impersonation.destroy');
});

require __DIR__.'/settings.php';
