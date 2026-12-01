<?php

namespace App\Features\PromoBanners\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * A banner image is either an already stored file name or a base64 data URL of a PNG, JPEG, or WebP image.
 */
class ValidBannerImage implements ValidationRule
{
    private const array ALLOWED_MIMES = ['image/png', 'image/jpeg', 'image/webp'];

    private const array ALLOWED_TYPES = [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP];

    private const int MAX_BYTES = 5 * 1024 * 1024;

    /** @param Closure(string, ?string=): PotentiallyTranslatedString $fail */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (!is_string($value) || !str_starts_with($value, 'data:')) {
            return;
        }

        $decoded = self::decode($value);

        if ($decoded === null) {
            $fail(__('promo-banners::messages.invalid_image'));

            return;
        }

        [$mime, $bytes] = $decoded;

        if (
            strlen($bytes) > self::MAX_BYTES
            || !in_array($mime, self::ALLOWED_MIMES, true)
            || !self::isRaster($bytes)
        ) {
            $fail(__('promo-banners::messages.invalid_image'));
        }
    }

    /** @return array{0: string, 1: string}|null */
    private static function decode(mixed $value): ?array
    {
        $pattern = '/^data:(image\/[A-Za-z0-9.+-]+);base64,(.*)$/s';

        if (!is_string($value) || preg_match($pattern, $value, $matches) !== 1) {
            return null;
        }

        $bytes = base64_decode($matches[2], true);

        return $bytes === false ? null : [strtolower($matches[1]), $bytes];
    }

    private static function isRaster(string $bytes): bool
    {
        $info = rescue(static fn () => getimagesizefromstring($bytes), null, report: false);

        return is_array($info) && in_array($info[2], self::ALLOWED_TYPES, true);
    }
}
