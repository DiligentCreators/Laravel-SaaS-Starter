<?php

use App\Http\Controllers\Audit\AuditLogController;
use App\Http\Controllers\Billing\BillingController;
use App\Http\Controllers\Branches\BranchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Domains\TenantDomainController;
use App\Http\Controllers\EmailLogs\EmailLogController as TenantEmailLogController;
use App\Http\Controllers\Files\StoredFileController;
use App\Http\Controllers\Roles\RoleController;
use App\Http\Controllers\Settings\TeamBrandingController;
use App\Http\Controllers\Settings\TeamMailSettingController;
use App\Http\Controllers\Settings\TeamSettingsController;
use App\Http\Controllers\Settings\WorkspaceWebhookController;
use App\Http\Controllers\Support\SupportRequestController;
use App\Http\Controllers\Workspace\TeamStaffController;
use App\Http\Controllers\Workspace\WorkspaceModuleController;
use Illuminate\Support\Facades\Route;

Route::get('dashboard', DashboardController::class)->name('dashboard');
Route::get('team', [TeamStaffController::class, 'index'])->name('team.show');

Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
Route::patch('roles/{role}', [RoleController::class, 'update'])->whereNumber('role')->name('roles.update');
Route::post('roles/{role}/duplicate', [RoleController::class, 'duplicate'])->whereNumber('role')->name('roles.duplicate');
Route::delete('roles/{role}', [RoleController::class, 'destroy'])->whereNumber('role')->name('roles.destroy');
Route::put('roles/{role}/permissions', [RoleController::class, 'updatePermissions'])->whereNumber('role')->name('roles.permissions.update');

Route::get('modules', [WorkspaceModuleController::class, 'edit'])->name('workspace-modules.edit');
Route::put('modules', [WorkspaceModuleController::class, 'update'])->name('workspace-modules.update');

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
Route::patch('team-settings/theme', [TeamSettingsController::class, 'updateTheme'])->name('team-settings.theme');
Route::post('team-settings/logo', [TeamBrandingController::class, 'store'])->name('team-settings.logo.store');
Route::delete('team-settings/logo', [TeamBrandingController::class, 'destroy'])->name('team-settings.logo.destroy');
Route::put('team-settings/mail', [TeamMailSettingController::class, 'update'])->name('team-settings.mail.update');
Route::post('team-settings/mail/test', [TeamMailSettingController::class, 'test'])
    ->middleware('throttle:mail-test')
    ->name('team-settings.mail.test');
Route::post('team-settings/webhooks', [WorkspaceWebhookController::class, 'store'])->name('team-settings.webhooks.store');
Route::patch('team-settings/webhooks/{webhook}', [WorkspaceWebhookController::class, 'update'])
    ->whereNumber('webhook')
    ->name('team-settings.webhooks.update');
Route::post('team-settings/webhooks/{webhook}/rotate', [WorkspaceWebhookController::class, 'rotate'])
    ->whereNumber('webhook')
    ->name('team-settings.webhooks.rotate');
Route::post('team-settings/webhooks/{webhook}/test', [WorkspaceWebhookController::class, 'test'])
    ->middleware('throttle:webhook-test')
    ->whereNumber('webhook')
    ->name('team-settings.webhooks.test');
Route::delete('team-settings/webhooks/{webhook}', [WorkspaceWebhookController::class, 'destroy'])
    ->whereNumber('webhook')
    ->name('team-settings.webhooks.destroy');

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

foreach (glob(base_path('routes/modules/*.php')) ?: [] as $saasModuleRoutes) {
    require $saasModuleRoutes;
}
