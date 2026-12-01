<?php

use App\Exceptions\SubsonicAwareErrorRenderer;
use App\Features\Auth\Http\Middleware\EnsureConsentIsAccepted;
use App\Http\Middleware\AddBuildHeader;
use App\Http\Middleware\AddRequestContextForLogging;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\AuthenticateAudioRequests;
use App\Http\Middleware\ContentSecurityPolicy;
use App\Http\Middleware\EnsureEmbedsEnabled;
use App\Http\Middleware\EnsurePodcastsEnabled;
use App\Http\Middleware\EnsureRadioEnabled;
use App\Http\Middleware\ForceHttps;
use App\Http\Middleware\HandleDemoMode;
use App\Http\Middleware\ObjectStorageAuthenticate;
use App\Http\Middleware\RestrictPlusFeatures;
use App\Http\Middleware\SetLocaleFromBrowser;
use App\Http\Middleware\TrustHosts;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Sentry\Laravel\Integration as SentryIntegration;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        using: static function (): void {
            RouteServiceProvider::loadVersionAwareRoutes('web');
            RouteServiceProvider::loadVersionAwareRoutes('api');
            Route::middleware('api')->group(base_path('routes/subsonic.php'));
        },
        commands: __DIR__ . '/../routes/console.php',
        channels: __DIR__ . '/../routes/channels.php',
        health: '/up',
    )
    ->withExceptions(static function (Exceptions $exceptions): void {
        if (config('sentry.dsn')) {
            SentryIntegration::handles($exceptions);
        }

        $exceptions->render(static function (
            AuthenticationException $e,
            Request $request,
        ): JsonResponse|RedirectResponse {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Unauthenticated.'], 401);
            }

            return redirect()->guest('/');
        });

        // @mago-ignore lint:prefer-first-class-callable (Laravel reflects on the closure's parameter
        // types to decide which exceptions this renderer applies to)
        $exceptions->render(
            static fn (Throwable $e, Request $request): ?SymfonyResponse => SubsonicAwareErrorRenderer::render(
                $e,
                $request,
            ),
        );

        // Surface Subsonic clients hitting unmapped routes so we can implement missing endpoints.
        // NotFoundHttpException is normally on Laravel's internalDontReport list.
        $exceptions->reportable(static function (NotFoundHttpException $e): bool {
            if (request()->is('rest/*')) {
                Log::error('Missing Subsonic route: ' . $e->getMessage(), ['exception' => $e]);
            }

            return false;
        });
    })
    ->create();
