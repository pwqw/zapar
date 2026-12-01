<?php

namespace App\Features\Branding\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;
use SimpleXMLElement;

class ValidBrandingImage implements ValidationRule
{
    private const array RASTER_MIMES = ['image/png', 'image/jpeg', 'image/webp'];

    private const array SVG_MIMES = ['image/svg+xml'];

    private const array RASTER_TYPES = [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP];

    public function __construct(
        private readonly bool $allowSvg = false,
        private readonly int $maxBytes = 5 * 1024 * 1024,
    ) {}

    /** @param Closure(string, ?string=): PotentiallyTranslatedString $fail */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null) {
            return;
        }

        $decoded = self::decode($value);

        if ($decoded === null) {
            $fail(__('branding::messages.invalid_image'));

            return;
        }

        [$mime, $bytes] = $decoded;

        if (strlen($bytes) > $this->maxBytes || !$this->isAllowedImage($mime, $bytes)) {
            $fail(__('branding::messages.invalid_image'));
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

    private function isAllowedImage(string $mime, string $bytes): bool
    {
        if (in_array($mime, self::SVG_MIMES, true)) {
            return $this->allowSvg && self::isSvg($bytes);
        }

        return in_array($mime, self::RASTER_MIMES, true) && self::isAllowedRaster($bytes);
    }

    private static function isAllowedRaster(string $bytes): bool
    {
        $info = rescue(static fn () => getimagesizefromstring($bytes), null, report: false);

        return is_array($info) && in_array($info[2], self::RASTER_TYPES, true);
    }

    private static function isSvg(string $bytes): bool
    {
        if (!str_starts_with(ltrim($bytes), '<')) {
            return false;
        }

        $xml = rescue(static fn () => simplexml_load_string($bytes, options: LIBXML_NONET), null, report: false);

        return $xml instanceof SimpleXMLElement && strtolower($xml->getName()) === 'svg';
    }
}
