<?php

use App\Features\Branding\Http\Controllers\GetBrandingIdentityController;
use App\Features\Branding\Http\Controllers\UpdateBrandingIdentityController;
use Illuminate\Support\Facades\Route;

Route::get('settings/branding-identity', GetBrandingIdentityController::class)->name('branding-identity.show');

Route::middleware('auth')->group(static function (): void {
    Route::put('settings/branding-identity', UpdateBrandingIdentityController::class)->name('branding-identity.update');
});
