<?php

namespace App\Features\PromoBanners\Services;

use App\Features\PromoBanners\Values\Banner;
use Carbon\CarbonInterface;

class PromoBannerResolver
{
    /**
     * Pick the banner that each placement should render for a given visitor.
     *
     * @param list<Banner> $banners
     *
     * @return list<Banner>
     */
    public function resolve(array $banners, bool $isAuthenticated, CarbonInterface $now): array
    {
        $resolved = [];

        foreach ($banners as $banner) {
            if (!$banner->enabled) {
                continue;
            }

            if (!self::isWithinWindow($banner, $now)) {
                continue;
            }

            if (!self::matchesAudience($banner, $isAuthenticated)) {
                continue;
            }

            if (array_key_exists($banner->placement, $resolved)) {
                continue;
            }

            $resolved[$banner->placement] = $banner;
        }

        return array_values($resolved);
    }

    private static function isWithinWindow(Banner $banner, CarbonInterface $now): bool
    {
        if ($banner->startsAt !== null && $banner->startsAt->greaterThan($now)) {
            return false;
        }

        return $banner->endsAt === null || !$banner->endsAt->lessThan($now);
    }

    private static function matchesAudience(Banner $banner, bool $isAuthenticated): bool
    {
        return match ($banner->audience) {
            'guests' => !$isAuthenticated,
            'authenticated' => $isAuthenticated,
            default => true,
        };
    }
}
