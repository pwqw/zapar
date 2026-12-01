<?php

use App\Features\MySongs\Http\Controllers\GetMySongsQueueController;
use App\Features\MySongs\Http\Controllers\GetMySongsSummaryController;
use App\Features\MySongs\Http\Controllers\ListMySongsController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(static function (): void {
    Route::get('my-songs', ListMySongsController::class)->name('my-songs.index');
    Route::get('my-songs/summary', GetMySongsSummaryController::class)->name('my-songs.summary');
    Route::get('my-songs/queue', GetMySongsQueueController::class)->name('my-songs.queue');
});
