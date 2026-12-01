<?php

use App\Features\RemovePlus\Http\Controllers\ShowRemovePlusSettingsController;
use App\Features\RemovePlus\Http\Controllers\UpdateRemovePlusSettingsController;
use Illuminate\Support\Facades\Route;

Route::get('settings/remove-plus', ShowRemovePlusSettingsController::class)->name('remove-plus.show');

Route::put('settings/remove-plus', UpdateRemovePlusSettingsController::class)->name('remove-plus.update');
