<?php

namespace App\Features\Auth\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Uri;
use Illuminate\Translation\PotentiallyTranslatedString;
use Throwable;

/**
 * Validates a legal link without any network access: an absolute http(s) address with a host,
 * or a path on this site that starts with a single slash.
 */
class LegalUrl implements ValidationRule
{
    private const array ALLOWED_SCHEMES = ['http', 'https'];

    /** @param Closure(string, ?string=): PotentiallyTranslatedString $fail */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $failureKey = self::failureKey($value);

        if ($failureKey !== null) {
            $fail(__('app.' . $failureKey));
        }
    }

    public static function isValid(mixed $value): bool
    {
        return self::failureKey($value) === null;
    }

    private static function failureKey(mixed $value): ?string
    {
        if (!is_string($value) || $value === '') {
            return 'legal_url_invalid';
        }

        $whitespaceCheck = preg_match('/[\s\x00-\x1F\x7F\\\\]/u', $value);

        if ($whitespaceCheck !== 0) {
            return 'legal_url_invalid';
        }

        if (str_starts_with($value, '//')) {
            return 'legal_url_protocol_relative';
        }

        if (preg_match('/^([A-Za-z][A-Za-z0-9+.\-]*):/', $value, $matches) === 1) {
            if (!in_array(strtolower($matches[1]), self::ALLOWED_SCHEMES, true)) {
                return 'legal_url_scheme';
            }

            return self::absoluteUrlFailureKey($value);
        }

        return str_starts_with($value, '/') ? null : 'legal_url_invalid';
    }

    private static function absoluteUrlFailureKey(string $value): ?string
    {
        try {
            $uri = Uri::of($value);
        } catch (Throwable) {
            return 'legal_url_invalid';
        }

        if ($uri->user() !== null || $uri->password() !== null) {
            return 'legal_url_credentials';
        }

        $host = $uri->host();

        return $host === null || $host === '' ? 'legal_url_invalid' : null;
    }
}
