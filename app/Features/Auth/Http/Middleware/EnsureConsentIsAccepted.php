<?php

namespace App\Features\Auth\Http\Middleware;

use App\Features\Auth\Http\AnonymousSessionRoutes;
use App\Features\Auth\Services\ConsentService;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureConsentIsAccepted
{
    private const array SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function __construct(
        private readonly ConsentService $consentService,
    ) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user instanceof User || in_array($request->getMethod(), self::SAFE_METHODS, true)) {
            return $next($request);
        }

        if ($this->isExcludedRoute($request, $user) || !$this->consentService->configuration()->isConfigured()) {
            return $next($request);
        }

        if (!$this->consentService->isPending($user)) {
            return $next($request);
        }

        return response()->json([
            'message' => __('app.consent_required'),
            'code' => 'consent_required',
        ], Response::HTTP_FORBIDDEN);
    }

    private function isExcludedRoute(Request $request, User $user): bool
    {
        if ($request->is('api/consent/accept')) {
            return true;
        }

        if ($request->isMethod('DELETE') && $request->is('api/me')) {
            return true;
        }

        return $user->isAnonymous() && AnonymousSessionRoutes::isEstablishment($request);
    }
}
