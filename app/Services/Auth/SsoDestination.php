<?php

namespace App\Services\Auth;

use Illuminate\Support\Uri;

final class SsoDestination
{
    public static function fromQuery(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        if ($value === '' || str_contains($value, '\\')) {
            return null;
        }

        if (str_starts_with($value, '/') && !str_starts_with($value, '//')) {
            return $value;
        }

        if (!str_contains($value, '://')) {
            return null;
        }

        $uri = Uri::of($value);
        $scheme = $uri->scheme();

        if ($scheme !== 'http' && $scheme !== 'https') {
            return null;
        }

        if ($uri->host() === null || $uri->host() !== Uri::of(config('app.url'))->host()) {
            return null;
        }

        return $value;
    }
}
