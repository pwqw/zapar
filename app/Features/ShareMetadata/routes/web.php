<?php

use App\Features\ShareMetadata\Http\Controllers\ShareShellController;
use Illuminate\Support\Facades\Route;

if (!config('koel.clean_urls.enabled')) {
    return;
}

Route::get('songs/{id}', ShareShellController::class)->name('share-metadata.songs.show');

Route::get('episodes/{id}', ShareShellController::class)->name('share-metadata.episodes.show');

Route::get('albums/{id}/{tab?}', ShareShellController::class)->name('share-metadata.albums.show')->where(
    'tab',
    'songs|other-albums|information',
);

Route::get('artists/{id}/{tab?}', ShareShellController::class)->name('share-metadata.artists.show')->where(
    'tab',
    'songs|albums|information|events',
);

Route::get('playlists/{id}', ShareShellController::class)->name('share-metadata.playlists.show');

Route::get('podcasts/{id}', ShareShellController::class)->name('share-metadata.podcasts.show');

Route::get('radio/stations/{id}', ShareShellController::class)->name('share-metadata.radio-stations.show');

Route::get('document/{slug}', ShareShellController::class)->name('share-metadata.documents.show');
