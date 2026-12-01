<?php

namespace App\Features\PromoBanners\Validation;

use App\Features\PromoBanners\Values\BannerDate;
use Illuminate\Validation\Validator;

/**
 * Checks that need the whole row, so they run after the shape rules declared on the settings group.
 */
final class BannerRowValidator
{
    public static function validateRows(Validator $validator, mixed $rows): void
    {
        if (!is_array($rows)) {
            return;
        }

        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                continue;
            }

            $position = (int) $index;
            self::validateWindow($validator, $position, $row);
            BannerQrValidator::validate($validator, $position, $row);
        }
    }

    /** @param array<array-key, mixed> $row */
    private static function validateWindow(Validator $validator, int $index, array $row): void
    {
        $startsAt = BannerDate::parse($row['starts_at'] ?? null);
        $endsAt = BannerDate::parse($row['ends_at'] ?? null);

        if ($startsAt === null || $endsAt === null || !$endsAt->lessThan($startsAt)) {
            return;
        }

        $validator->errors()->add("banners.$index.ends_at", __('promo-banners::messages.ends_before_starts'));
    }
}
