<?php

namespace App\Features\WelcomeMessage\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Uri;
use Illuminate\Translation\PotentiallyTranslatedString;
use Throwable;

/**
 * Accepts an absolute http(s) address with a host, or a path on this site that starts with a single slash.
 */
class SafeLinkUrl implements ValidationRule
{
    private const array ALLOWED_SCHEMES = ['http', 'https'];

    /** @param Closure(string, ?string=): PotentiallyTranslatedString $fail */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $failureKey = self::failureKey($value);

        if ($failureKey !== null) {
            $fail(__('welcome-message::welcome_message.' . $failureKey));
        }
    }

    private static function failureKey(mixed $value): ?string
    {
        if (!is_string($value) || $value === '') {
            return 'url_invalid';
        }

        if (preg_match('/[\s\x00-\x1F\x7F\\\\]/u', $value) !== 0) {
            return 'url_invalid';
        }

        if (str_starts_with($value, '//')) {
            return 'url_protocol_relative';
        }

        if (preg_match('/^([A-Za-z][A-Za-z0-9+.\-]*):/', $value, $matches) === 1) {
            if (!in_array(strtolower($matches[1]), self::ALLOWED_SCHEMES, true)) {
                return 'url_scheme';
            }

            return self::absoluteUrlFailureKey($value);
        }

        return str_starts_with($value, '/') ? null : 'url_invalid';
    }

    private static function absoluteUrlFailureKey(string $value): ?string
    {
        try {
            $uri = Uri::of($value);
        } catch (Throwable) {
            return 'url_invalid';
        }

        if ($uri->user() !== null || $uri->password() !== null) {
            return 'url_credentials';
        }

        $host = $uri->host();

        return $host === null || $host === '' ? 'url_invalid' : null;
    }
}
