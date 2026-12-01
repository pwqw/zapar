<?php

namespace App\Services\Radio;

use App\Exceptions\UnsafeUrlException;
use App\Services\Network\Network;
use Closure;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Uri as IlluminateUri;
use Psr\Http\Message\RequestInterface;
use Throwable;

/**
 * Resolves the concrete origins a radio stream is served from, following redirects
 * by hand so each hop is validated before it is contacted and no audio body is read.
 */
class RadioStationOriginResolver
{
    private const int MAX_REDIRECTS = 3;

    private const array REDIRECT_STATUSES = [301, 302, 303, 307, 308];

    public function __construct(
        private readonly Network $network,
    ) {}

    /**
     * @return list<string>
     */
    public function resolve(string $url): array
    {
        $origins = [];
        $visited = [];
        $currentUrl = $url;

        for ($redirects = 0;; $redirects++) {
            $publicIps = $this->publicIpsOrFail($currentUrl);

            $origin = self::originOf($currentUrl);

            if ($origin !== null) {
                $origins[] = $origin;
            }

            $nextUrl = $this->followOneRedirect($currentUrl, $publicIps);

            if ($nextUrl === null) {
                break;
            }

            throw_if(
                $redirects >= self::MAX_REDIRECTS,
                UnsafeUrlException::class,
                sprintf('Refusing to resolve URL with more than %d redirects: %s', self::MAX_REDIRECTS, $url),
            );

            throw_if(
                in_array($nextUrl, $visited, true),
                UnsafeUrlException::class,
                sprintf('Refusing to resolve URL that redirects in a loop: %s', $url),
            );

            $visited[] = $currentUrl;
            $currentUrl = $nextUrl;
        }

        $origins = array_values(array_unique($origins));

        throw_unless($origins, UnsafeUrlException::forUrl($url));

        return $origins;
    }

    public static function originOf(string $url): ?string
    {
        try {
            $uri = IlluminateUri::of($url);
        } catch (Throwable) {
            return null;
        }

        $scheme = strtolower((string) $uri->scheme());
        $host = $uri->host();
        $port = $uri->port();

        return match (true) {
            !in_array($scheme, ['http', 'https'], true) => null,
            !$host => null,
            $port !== null && ($port < 1 || $port > 65_535) => null,
            $port === null => sprintf('%s://%s', $scheme, strtolower($host)),
            default => sprintf('%s://%s:%d', $scheme, strtolower($host), $port),
        };
    }

    /**
     * @return list<string>
     */
    private function publicIpsOrFail(string $url): array
    {
        $publicIps = $this->network->resolveUrlToPublicIps($url);

        throw_unless($publicIps, UnsafeUrlException::forUrl($url));

        return $publicIps;
    }

    /**
     * @param list<string> $publicIps
     */
    private function followOneRedirect(string $url, array $publicIps): ?string
    {
        try {
            $response = Http::withMiddleware($this->pinResolvedIps($url, $publicIps))
                ->withOptions([
                    'allow_redirects' => false,
                    'connect_timeout' => 5,
                    'timeout' => 10,
                ])
                ->head($url);
        } catch (Throwable) {
            return null;
        }

        if (!in_array($response->status(), self::REDIRECT_STATUSES, true)) {
            return null;
        }

        $location = $response->header('Location');

        if (!$location) {
            return null;
        }

        return (string) UriResolver::resolve(new Uri($url), new Uri($location));
    }

    /**
     * Pins the IPs already validated for this hop into curl, so the request cannot
     * trigger a second DNS lookup that a rebinding resolver could answer with a
     * private address. Middleware, rather than a replaced handler, keeps
     * Http::fake() able to intercept — same approach as SafeHttp.
     *
     * @param list<string> $publicIps
     */
    private function pinResolvedIps(string $url, array $publicIps): Closure
    {
        $uri = new Uri($url);
        $host = $uri->getHost();
        $port = $uri->getPort() ?? self::defaultPortForScheme($uri->getScheme());

        return static function (callable $next) use ($host, $port, $publicIps): Closure {
            return static function (RequestInterface $request, array $options) use ($next, $host, $port, $publicIps) {
                if (!filter_var(Network::unwrapIpv6Literal($host), FILTER_VALIDATE_IP)) {
                    $pinnedAddresses = implode(',', array_map(self::formatIpForCurlResolve(...), $publicIps));

                    $options['curl'] ??= [];
                    $options['curl'][CURLOPT_RESOLVE] = [
                        ...($options['curl'][CURLOPT_RESOLVE] ?? []),
                        sprintf('%s:%d:%s', $host, $port, $pinnedAddresses),
                    ];
                }

                return $next($request, $options);
            };
        };
    }

    private static function formatIpForCurlResolve(string $ip): string
    {
        return str_contains($ip, ':') ? sprintf('[%s]', $ip) : $ip;
    }

    private static function defaultPortForScheme(string $scheme): int
    {
        return match ($scheme) {
            'https' => 443,
            default => 80,
        };
    }
}
