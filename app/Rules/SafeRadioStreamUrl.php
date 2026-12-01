<?php

namespace App\Rules;

use App\Exceptions\UnsafeUrlException;
use App\Services\Radio\RadioStationOriginResolver;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Request;
use Illuminate\Support\Uri;
use Illuminate\Translation\PotentiallyTranslatedString;
use Throwable;

/**
 * Rejects a radio stream URL that the page could not play without breaking the
 * policy: plain HTTP when the application is served over HTTPS opens a mixed-content
 * hole, and a stream that redirects into a private range is an SSRF vector.
 */
class SafeRadioStreamUrl implements ValidationRule
{
    public function __construct(
        private ?RadioStationOriginResolver $resolver = null,
        private ?Request $request = null,
    ) {
        $this->resolver ??= app(RadioStationOriginResolver::class);
        $this->request ??= app(Request::class);
    }

    /** @param Closure(string, ?string=): PotentiallyTranslatedString $fail */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $url = (string) $value;

        try {
            $uri = Uri::of($url);
        } catch (Throwable) {
            $fail(__('app.attribute_not_valid_url'));

            return;
        }

        if ($this->request->isSecure() && $uri->scheme() === 'http') {
            $fail('The :attribute must use HTTPS when this application is served over HTTPS.');

            return;
        }

        try {
            $this->resolver->resolve($url);
        } catch (UnsafeUrlException) {
            $fail(__('app.attribute_must_point_to_public_url'));
        }
    }
}
