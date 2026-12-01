<?php

namespace Tests\Unit\Features\Support;

use App\Features\Support\Enums\UiSurface;
use App\Features\Support\UiFlagRegistry;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UiFlagRegistryTest extends TestCase
{
    #[Test]
    public function treatsEverySurfaceAsVisibleByDefault(): void
    {
        $registry = new UiFlagRegistry();

        foreach (UiSurface::cases() as $surface) {
            self::assertTrue($registry->isVisible($surface));
        }

        self::assertSame([], $registry->all());
    }

    #[Test]
    public function hidesARegisteredSurface(): void
    {
        $registry = new UiFlagRegistry();
        $registry->register(UiSurface::PLUS_UPGRADE, false);

        self::assertFalse($registry->isVisible(UiSurface::PLUS_UPGRADE));
        self::assertSame(['plus_upgrade' => false], $registry->all());
    }

    #[Test]
    public function keepsSurfacesIndependentOfEachOther(): void
    {
        $registry = new UiFlagRegistry();
        $registry->register(UiSurface::PLUS_UPGRADE, false);
        $registry->register(UiSurface::PLUS_SUPPORT, true);

        self::assertFalse($registry->isVisible(UiSurface::PLUS_UPGRADE));
        self::assertTrue($registry->isVisible(UiSurface::PLUS_SUPPORT));
        self::assertTrue($registry->isVisible(UiSurface::PLUS_ATTRIBUTION));
    }
}
