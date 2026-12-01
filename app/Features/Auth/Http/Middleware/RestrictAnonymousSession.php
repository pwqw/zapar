<?php

namespace App\Features\Auth\Http\Middleware;

use App\Features\Auth\Http\AnonymousSessionRoutes;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictAnonymousSession
{
    private const array SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    private const array DENIED_READS = [
        'api/users*',
        'api/user*',
        'api/settings*',
    ];

    private const array ALLOWED_MUTATIONS = [
        'api/interaction/play',
        'api/queue/*',
        'api/me/preferences',
        'api/me/equalizer-presets*',
        'api/songs/by-ids',
        'api/songs/by-folders',
        'api/consent/accept',
        'api/broadcasting/auth',
        'api/embed-options',
        'api/embeds/*',
    ];

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user instanceof User || !$user->isAnonymous()) {
            return $next($request);
        }

        abort_if($request->is(...self::DENIED_READS), Response::HTTP_FORBIDDEN, __('auth::anonymous.forbidden'));

        if (in_array($request->getMethod(), self::SAFE_METHODS, true)) {
            return $next($request);
        }

        $allowed =
            $request->is(...self::ALLOWED_MUTATIONS)
            || AnonymousSessionRoutes::isEstablishment($request)
            || $request->isMethod('DELETE') && $request->is('api/me');

        abort_if(!$allowed, Response::HTTP_FORBIDDEN, __('auth::anonymous.forbidden'));

        return $next($request);
    }
}
