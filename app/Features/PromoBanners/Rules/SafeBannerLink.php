<?php

namespace App\Features\PromoBanners\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Uri;
use Illuminate\Translation\PotentiallyTranslatedString;
use Throwable;

/**
 * Accepts an absolute http(s) address with a host, or a path on this site that starts with a single slash.
 */
class SafeBannerLink implements ValidationRule
{
    private const array ALLOWED_SCHEMES = ['http', 'https'];

    /** @param Closure(string, ?string=): PotentiallyTranslatedString $fail */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $failureKey = self::failureKey($value);

        if ($failureKey !== null) {
            $fail(__('promo-banners::messages.' . $failureKey));
        }
    }

    public static function isValid(mixed $value): bool
    {
        return self::failureKey($value) === null;
    }

    private static function failureKey(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_string($value)) {
            return 'link_invalid';
        }

        if (preg_match('/[\s\x00-\x1F\x7F\\\\]/u', $value) !== 0) {
            return 'link_invalid';
        }

        if (str_starts_with($value, '//')) {
            return 'link_protocol_relative';
        }

        if (preg_match('/^([A-Za-z][A-Za-z0-9+.\-]*):/', $value, $matches) === 1) {
            if (!in_array(strtolower($matches[1]), self::ALLOWED_SCHEMES, true)) {
                return 'link_scheme';
            }

            return self::absoluteUrlFailureKey($value);
        }

        return str_starts_with($value, '/') ? null : 'link_invalid';
    }

    private static function absoluteUrlFailureKey(string $value): ?string
    {
        try {
            $uri = Uri::of($value);
        } catch (Throwable) {
            return 'link_invalid';
        }

        if ($uri->user() !== null || $uri->password() !== null) {
            return 'link_credentials';
        }

        $host = $uri->host();

        return $host === null || $host === '' ? 'link_invalid' : null;
    }
}
