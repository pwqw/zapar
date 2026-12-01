<?php

namespace App\Services\Network;

use Illuminate\Support\Uri;
use IPLib\Factory;
use IPLib\Range\Type as RangeType;
use Throwable;

/**
 * Extracts the exact `scheme://host[:port]` a stored media URL is served from,
 * rejecting values that must never reach a Content-Security-Policy.
 */
final class UrlOrigin
{
    public static function of(string $url): ?string
    {
        if (str_contains($url, '*')) {
            return null;
        }

        try {
            $uri = Uri::of($url);
        } catch (Throwable) {
            return null;
        }

        $scheme = strtolower((string) $uri->scheme());
        $host = $uri->host();

        if (!in_array($scheme, ['http', 'https'], true) || !$host) {
            return null;
        }

        if ($uri->user() !== null || $uri->password() !== null) {
            return null;
        }

        if (self::isNonPublicIpLiteral($host)) {
            return null;
        }

        $port = $uri->port();

        return $port === null
            ? sprintf('%s://%s', $scheme, strtolower($host))
            : sprintf('%s://%s:%d', $scheme, strtolower($host), $port);
    }

    private static function isNonPublicIpLiteral(string $host): bool
    {
        $literal = Factory::parseAddressString(Network::unwrapIpv6Literal($host));

        return $literal !== null && $literal->getRangeType() !== RangeType::T_PUBLIC;
    }
}
