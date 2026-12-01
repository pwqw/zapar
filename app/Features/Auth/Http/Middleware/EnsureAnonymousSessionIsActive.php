<?php

namespace App\Features\Auth\Http\Middleware;

use App\Features\Auth\Http\AnonymousSessionRoutes;
use App\Features\Auth\Services\AnonymousSessionService;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAnonymousSessionIsActive
{
    public function __construct(
        private readonly AnonymousSessionService $anonymousSessions,
    ) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user instanceof User || !$user->isAnonymous() || AnonymousSessionRoutes::isEstablishment($request)) {
            return $next($request);
        }

        if ($this->anonymousSessions->isExpired($user)) {
            $this->anonymousSessions->terminate($user);

            return response()->json([
                'message' => __('auth::anonymous.session_expired'),
                'code' => 'anonymous_session_expired',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $this->anonymousSessions->touch($user);

        return $next($request);
    }
}
