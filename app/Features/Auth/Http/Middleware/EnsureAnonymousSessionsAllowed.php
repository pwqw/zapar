<?php

namespace App\Features\Auth\Http\Middleware;

use Closure;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAnonymousSessionsAllowed
{
    public function __construct(
        #[Config('koel.misc.allow_anonymous')]
        private readonly bool $allowAnonymous = false,
    ) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->allowAnonymous) {
            abort(Response::HTTP_NOT_FOUND);
        }

        return $next($request);
    }
}
