<?php

use App\Features\Encyclopedia\Http\Controllers\EncyclopediaController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(static function (): void {
    Route::get('encyclopedia/artists/{artist}', [EncyclopediaController::class, 'showArtist'])->name(
        'encyclopedia.artists.show',
    );
    Route::get('encyclopedia/albums/{album}', [EncyclopediaController::class, 'showAlbum'])->name(
        'encyclopedia.albums.show',
    );

    Route::post('encyclopedia/artists/{artist}/load', [EncyclopediaController::class, 'loadArtist'])->name(
        'encyclopedia.artists.load',
    );
    Route::post('encyclopedia/albums/{album}/load', [EncyclopediaController::class, 'loadAlbum'])->name(
        'encyclopedia.albums.load',
    );

    Route::delete('encyclopedia/artists/{artist}', [EncyclopediaController::class, 'clearArtist'])->name(
        'encyclopedia.artists.clear',
    );
    Route::delete('encyclopedia/albums/{album}', [EncyclopediaController::class, 'clearAlbum'])->name(
        'encyclopedia.albums.clear',
    );
});
