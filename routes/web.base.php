<?php

use App\Facades\ITunes;
use App\Http\Controllers\AppManifestController;
use App\Http\Controllers\AuthorizeDropboxController;
use App\Http\Controllers\Demo\IndexController as DemoIndexController;
use App\Http\Controllers\Demo\NewSessionController;
use App\Http\Controllers\DownloadSongController;
use App\Http\Controllers\IndexController;
use App\Http\Controllers\LastfmController;
use App\Http\Controllers\PlayController;
use App\Http\Controllers\RemoteManifestController;
use App\Http\Controllers\SSO\GoogleCallbackController;
use App\Http\Controllers\SSO\OpenIDConnectCallbackController;
use App\Http\Controllers\StreamEmbedController;
use App\Http\Controllers\ViewSongOnITunesController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Response;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Laravel\Socialite\Facades\Socialite;

$sessionMiddleware = [StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class];

Route::middleware('web')
    ->prefix('demo')
    ->group(static function (): void {
        Route::get('/new-session', NewSessionController::class)->name('demo.new-session')->middleware('throttle:10,1');
    });
