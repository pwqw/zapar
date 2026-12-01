<?php

namespace App\Rules;

use App\Exceptions\UnsafeUrlException;
use App\Services\Radio\RadioStationOriginResolver;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Uri;
use Illuminate\Translation\PotentiallyTranslatedString;
use Throwable;

/**
 * Rejects a radio stream URL that resolves into a private address range, directly
 * or through a redirect, guarding against SSRF. Plain HTTP is accepted; a browser
 * on an HTTPS page blocks it as mixed content on its own.
 */
class SafeRadioStreamUrl implements ValidationRule
{
    public function __construct(
        private ?RadioStationOriginResolver $resolver = null,
    ) {
        $this->resolver ??= app(RadioStationOriginResolver::class);
    }

    /** @param Closure(string, ?string=): PotentiallyTranslatedString $fail */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $url = (string) $value;

        try {
            Uri::of($url);
        } catch (Throwable) {
            $fail(__('app.attribute_not_valid_url'));

            return;
        }

        try {
            $this->resolver->resolve($url);
        } catch (UnsafeUrlException) {
            $fail(__('app.attribute_must_point_to_public_url'));
        }
    }
}
