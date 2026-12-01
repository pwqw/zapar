<?php

namespace App\Features\PromoBanners\Validation;

use Illuminate\Validation\Validator;

/**
 * A generated QR needs a link to encode; an uploaded one needs the image to show.
 */
final class BannerQrValidator
{
    /**
     * @param array<array-key, mixed> $row
     */
    public static function validate(Validator $validator, int $index, array $row): void
    {
        match ($row['qr_mode'] ?? 'none') {
            'generated' => self::requireLink($validator, $index, $row),
            'uploaded' => self::requireImage($validator, $index, $row),
            default => null,
        };
    }

    /** @param array<array-key, mixed> $row */
    private static function requireLink(Validator $validator, int $index, array $row): void
    {
        if (blank($row['link_url'] ?? null)) {
            $validator->errors()->add("banners.$index.link_url", __('promo-banners::messages.qr_link_required'));
        }
    }

    /** @param array<array-key, mixed> $row */
    private static function requireImage(Validator $validator, int $index, array $row): void
    {
        if (blank($row['qr_image'] ?? null)) {
            $validator->errors()->add("banners.$index.qr_image", __('promo-banners::messages.qr_image_required'));
        }
    }
}
