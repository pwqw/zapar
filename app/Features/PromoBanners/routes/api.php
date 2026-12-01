<?php

use App\Features\PromoBanners\Http\Controllers\ListPromoBannersController;
use App\Features\PromoBanners\Http\Controllers\ShowPromoBannersSettingsController;
use App\Features\PromoBanners\Http\Controllers\UpdatePromoBannersSettingsController;
use Illuminate\Support\Facades\Route;

Route::get('banners', ListPromoBannersController::class)->name('promo-banners.index');

Route::middleware('auth')->group(static function (): void {
    Route::get('settings/promo-banners', ShowPromoBannersSettingsController::class)->name(
        'promo-banners.settings.show',
    );
    Route::put('settings/promo-banners', UpdatePromoBannersSettingsController::class)->name(
        'promo-banners.settings.update',
    );
});
