<?php

use App\Features\Auth\Http\Controllers\AcceptConsentController;
use App\Features\Auth\Http\Controllers\ConsentConfigController;
use App\Features\Auth\Http\Controllers\ConsentStatusController;
use App\Features\Auth\Http\Controllers\CreateAnonymousSessionController;
use App\Features\Auth\Http\Controllers\LegalAcceptancesController;
use App\Features\Auth\Http\Controllers\ShowLegalSettingsController;
use App\Features\Auth\Http\Controllers\UpdateLegalSettingsController;
use App\Features\Auth\Http\Middleware\EnsureAnonymousSessionsAllowed;
use Illuminate\Support\Facades\Route;

Route::get('consent/config', ConsentConfigController::class)->name('consent.config');

Route::post('me/anonymous', CreateAnonymousSessionController::class)
    ->middleware(['throttle:10,1', EnsureAnonymousSessionsAllowed::class])
    ->name('auth.anonymous');

Route::middleware('auth')->group(static function (): void {
    Route::get('consent/status', ConsentStatusController::class)->name('consent.status');
    Route::post('consent/accept', AcceptConsentController::class)->name('consent.accept');

    Route::get('settings/legal', ShowLegalSettingsController::class)->name('settings.legal.show');
    Route::put('settings/legal', UpdateLegalSettingsController::class)->name('settings.legal.update');
    Route::get('settings/legal/acceptances', LegalAcceptancesController::class)->name('settings.legal.acceptances');
});
