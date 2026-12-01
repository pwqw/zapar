<?php

use App\Features\EmbeddedPages\Http\Controllers\ShowEmbeddedPageController;
use App\Features\EmbeddedPages\Http\Controllers\ShowEmbeddedPagesSettingsController;
use App\Features\EmbeddedPages\Http\Controllers\UpdateEmbeddedPagesSettingsController;
use Illuminate\Support\Facades\Route;

Route::get('embedded-pages/{slug}', ShowEmbeddedPageController::class)->name('embedded-pages.show');

Route::middleware('auth')->group(static function (): void {
    Route::get('settings/embedded-pages', ShowEmbeddedPagesSettingsController::class)->name(
        'embedded-pages.settings.show',
    );
    Route::put('settings/embedded-pages', UpdateEmbeddedPagesSettingsController::class)->name(
        'embedded-pages.settings.update',
    );
});
