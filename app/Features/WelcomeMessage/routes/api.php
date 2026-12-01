<?php

use App\Features\WelcomeMessage\Http\Controllers\ShowWelcomeMessageController;
use App\Features\WelcomeMessage\Http\Controllers\UpdateWelcomeMessageController;
use Illuminate\Support\Facades\Route;

Route::get('welcome-message', ShowWelcomeMessageController::class)->name('welcome-message.show');

Route::middleware('auth')->group(static function (): void {
    Route::put('settings/welcome-message', UpdateWelcomeMessageController::class)->name('welcome-message.update');
});
