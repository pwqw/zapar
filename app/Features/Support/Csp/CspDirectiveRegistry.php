<?php

namespace App\Features\Support\Csp;

use Closure;
use InvalidArgumentException;

/**
 * Collects the Content-Security-Policy directives every module contributes.
 *
 * A module registers sources from a provider or its `cspDirectives()` hook; the middleware
 * reads the merged result once per HTML response. A source may also be a closure, resolved
 * only when the header is built, for origins that depend on the request's user. The registry
 * ships the baseline every Koel page needs and nothing more — features add `media-src`,
 * `img-src`, `frame-src` and their own origins as they land.
 */
final class CspDirectiveRegistry
{
    /** @var array<string, list<Closure(): (array|string)>> */
    private array $lazyDirectives = [];

    /** @var array<string, list<string>> */
    private array $directives = [
        'default-src' => ["'self'"],
        'script-src' => ["'self'"],
        'style-src' => ["'self'", "'unsafe-inline'"],
        'img-src' => ["'self'", 'data:'],
        'font-src' => ["'self'", 'data:'],
        'connect-src' => ["'self'"],
        'object-src' => ["'none'"],
        'base-uri' => ["'self'"],
        'form-action' => ["'self'"],
    ];

    /**
     * @param string|list<string>|(Closure(): (array|string)) $sources
     */
    public function register(string $module, string $directive, array|string|Closure $sources): void
    {
        throw_unless(
            preg_match('/^[a-z][a-z0-9-]*$/', $directive) === 1,
            InvalidArgumentException::class,
            sprintf('Invalid CSP directive "%s" registered by module "%s".', $directive, $module),
        );

        if ($sources instanceof Closure) {
            $this->lazyDirectives[$directive][] = $sources;

            return;
        }

        $sources = self::normalizeSources($sources);

        if (!$sources) {
            return;
        }

        $existing = $this->directives[$directive] ?? [];

        $this->directives[$directive] = array_values(array_unique([...$existing, ...$sources]));
    }

    /**
     * @return array<string, list<string>>
     */
    public function directives(): array
    {
        $directives = $this->directives;

        foreach ($this->lazyDirectives as $directive => $resolvers) {
            $sources = [];

            foreach ($resolvers as $resolver) {
                $sources = [...$sources, ...self::normalizeSources($resolver())];
            }

            if (!$sources) {
                continue;
            }

            $directives[$directive] = array_values(array_unique([...($directives[$directive] ?? []), ...$sources]));
        }

        return $directives;
    }

    public function toHeader(string $nonce): string
    {
        $directives = $this->directives();
        $directives['script-src'] = array_values(array_unique([
            ...($directives['script-src'] ?? []),
            sprintf("'nonce-%s'", $nonce),
        ]));

        $parts = [];

        foreach ($directives as $directive => $sources) {
            if (!$sources) {
                continue;
            }

            $parts[] = $directive . ' ' . implode(' ', $sources);
        }

        return implode('; ', $parts);
    }

    /**
     * @param array<array-key, mixed>|string $sources
     *
     * @return list<string>
     */
    private static function normalizeSources(array|string $sources): array
    {
        $sources = is_string($sources) ? [$sources] : $sources;

        return array_values(array_filter(
            array_map(static fn (mixed $source): string => trim((string) $source), $sources),
            static fn (string $source): bool => $source !== '',
        ));
    }
}
