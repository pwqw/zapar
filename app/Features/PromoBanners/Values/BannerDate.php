<?php

namespace App\Features\PromoBanners\Values;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Throwable;

/**
 * The local date-time format shared by the stored rows, the settings form, and the admin API.
 */
final class BannerDate
{
    public const string FORMAT = 'Y-m-d\TH:i';

    public static function parse(mixed $value): ?CarbonImmutable
    {
        if ($value instanceof CarbonInterface) {
            return CarbonImmutable::instance($value);
        }

        if (!is_string($value) || $value === '') {
            return null;
        }

        try {
            $date = CarbonImmutable::createFromFormat(self::FORMAT, $value, (string) config('app.timezone'));
        } catch (Throwable) {
            return null;
        }

        return $date instanceof CarbonImmutable ? $date : null;
    }

    public static function format(?CarbonImmutable $value): ?string
    {
        return $value?->format(self::FORMAT);
    }
}
