<?php

namespace App\Features\Seeders\Demo\Hooks;

use App\Features\Seeders\Demo\Contracts\DemoFeatureHook;

final class PromoBannerHook implements DemoFeatureHook
{
    public function isAvailable(): bool
    {
        return false;
    }

    public function seed(): void {}

    public function seededMessage(): string
    {
        return 'Promo Banner: seeded reproducible state';
    }
}
