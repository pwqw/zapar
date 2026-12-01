<?php

namespace App\Features\PromoBanners\Services;

use App\Features\PromoBanners\Values\Banner;
use App\Models\Setting;

class PromoBannerRepository
{
    public const string STORAGE_KEY = 'banners';

    /**
     * Read every stored banner, skipping rows that can't describe a placement.
     *
     * @return list<Banner>
     */
    public function all(): array
    {
        $stored = Setting::get(self::STORAGE_KEY);

        if (!is_array($stored)) {
            return [];
        }

        $banners = [];

        foreach ($stored as $row) {
            if (!is_array($row)) {
                continue;
            }

            $banner = Banner::make($row);

            if (!in_array($banner->placement, Banner::PLACEMENTS, true)) {
                continue;
            }

            $banners[] = $banner;
        }

        return $banners;
    }
}
