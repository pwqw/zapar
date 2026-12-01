<?php

namespace App\Features\Branding\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidFaviconImage implements ValidationRule
{
    private const string ICO_MAGIC = "\x00\x00\x01\x00";

    public function __construct(
        private readonly int $maxBytes = 512 * 1024,
    ) {}

    /** @param Closure(string, ?string=): PotentiallyTranslatedString $fail */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null) {
            return;
        }

        $bytes = self::decode($value);

        if ($bytes === null || strlen($bytes) > $this->maxBytes || !self::isFavicon($bytes)) {
            $fail(__('branding::messages.invalid_favicon'));
        }
    }

    private static function decode(mixed $value): ?string
    {
        $pattern = '/^data:image\/[A-Za-z0-9.+-]+;base64,(.*)$/s';

        if (!is_string($value) || preg_match($pattern, $value, $matches) !== 1) {
            return null;
        }

        $bytes = base64_decode($matches[1], true);

        return $bytes === false ? null : $bytes;
    }

    private static function isFavicon(string $bytes): bool
    {
        if (str_starts_with($bytes, self::ICO_MAGIC)) {
            return true;
        }

        $info = rescue(static fn () => getimagesizefromstring($bytes), null, report: false);

        return is_array($info) && $info[2] === IMAGETYPE_PNG;
    }
}
