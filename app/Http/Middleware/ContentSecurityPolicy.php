<?php

namespace App\Http\Middleware;

use App\Features\Support\Csp\CspDirectiveRegistry;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ContentSecurityPolicy
{
    public function __construct(
        private readonly CspDirectiveRegistry $registry,
    ) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (!config('csp.enabled')) {
            return $next($request);
        }

        $nonce = Str::random(32);
        View::share('cspNonce', $nonce);

        $response = $next($request);

        if (!str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return $response;
        }

        // Only a real `/embed/*` path is detectable here. With clean URLs off the client keys the
        // embed off the URL fragment, which never reaches the server.
        $frameAncestors = $request->is('embed', 'embed/*', 'embeds', 'embeds/*')
            ? config('csp.embed_frame_ancestors')
            : config('csp.frame_ancestors');

        $requestRegistry = clone $this->registry;
        $requestRegistry->register('content-security-policy', 'frame-ancestors', $frameAncestors);

        $headerName = config('csp.report_only') ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';

        $response->headers->set($headerName, $requestRegistry->toHeader($nonce));

        return $response;
    }
}
