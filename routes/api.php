<?php

use App\Http\Controllers\Api\V1\TeamController;
use App\Http\Controllers\Api\V1\TokenController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Middleware\EnsureTeamMembership;
use App\Http\Middleware\EnsureTenantIsActive;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('module:api')->name('api.v1.')->group(function () {
    Route::post('tokens', [TokenController::class, 'store'])
        ->middleware('throttle:api-tokens')
        ->name('tokens.store');

    Route::middleware(['auth:sanctum', 'verified', 'throttle:api'])->group(function () {
        Route::delete('token', [TokenController::class, 'destroy'])->name('token.destroy');

        Route::get('user', [UserController::class, 'show'])
            ->middleware('abilities:user:read')
            ->name('user.show');

        Route::get('teams', [TeamController::class, 'index'])
            ->middleware('abilities:teams:read')
            ->name('teams.index');

        Route::middleware([EnsureTeamMembership::class, EnsureTenantIsActive::class])->group(function () {
            Route::get('teams/{team}', [TeamController::class, 'show'])
                ->middleware('abilities:teams:read')
                ->name('teams.show');

            Route::get('teams/{team}/entitlements', [TeamController::class, 'entitlements'])
                ->middleware('abilities:entitlements:read')
                ->name('teams.entitlements');
        });
    });
});
