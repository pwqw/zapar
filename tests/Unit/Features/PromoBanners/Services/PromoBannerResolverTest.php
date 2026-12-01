<?php

namespace Tests\Unit\Features\PromoBanners\Services;

use App\Features\PromoBanners\Services\PromoBannerResolver;
use App\Features\PromoBanners\Values\Banner;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PromoBannerResolverTest extends TestCase
{
    #[Test]
    public function includesBannersWhoseWindowEdgesMatchTheCurrentInstant(): void
    {
        $banners = [
            self::banner('starts-now', ['starts_at' => '2026-06-01T12:00']),
            self::banner('ends-now', ['placement' => 'footer_bar', 'ends_at' => '2026-06-01T12:00']),
        ];

        self::assertSame(['starts-now', 'ends-now'], self::resolveIds($banners, false));
    }

    #[Test]
    public function excludesBannersOutsideTheirWindow(): void
    {
        $banners = [
            self::banner('future', ['starts_at' => '2026-06-01T12:01']),
            self::banner('past', ['placement' => 'footer_bar', 'ends_at' => '2026-06-01T11:59']),
        ];

        self::assertSame([], self::resolveIds($banners, false));
    }

    #[Test]
    public function appliesTheAudienceOfTheVisitor(): void
    {
        $banners = [
            self::banner('guests', ['audience' => 'guests']),
            self::banner('authenticated', ['placement' => 'footer_bar', 'audience' => 'authenticated']),
        ];

        self::assertSame(['guests'], self::resolveIds($banners, false));
        self::assertSame(['authenticated'], self::resolveIds($banners, true));
    }

    #[Test]
    public function keepsOnlyTheFirstEnabledBannerOfEachPlacement(): void
    {
        $banners = [
            self::banner('disabled', ['enabled' => false]),
            self::banner('first'),
            self::banner('second'),
            self::banner('footer', ['placement' => 'footer_bar']),
        ];

        self::assertSame(['first', 'footer'], self::resolveIds($banners, false));
    }

    #[Test]
    public function includesBannersForEveryoneRegardlessOfTheVisitor(): void
    {
        $banners = [self::banner('everyone', ['audience' => 'all'])];

        self::assertSame(['everyone'], self::resolveIds($banners, false));
        self::assertSame(['everyone'], self::resolveIds($banners, true));
    }

    /**
     * @param list<Banner> $banners
     *
     * @return list<string>
     */
    private static function resolveIds(array $banners, bool $isAuthenticated): array
    {
        $now = CarbonImmutable::parse('2026-06-01 12:00:00');

        return array_map(
            static fn (Banner $banner): string => $banner->id,
            (new PromoBannerResolver())->resolve($banners, $isAuthenticated, $now),
        );
    }

    /** @param array<string, mixed> $overrides */
    private static function banner(string $id, array $overrides = []): Banner
    {
        return Banner::make(array_merge([
            'id' => $id,
            'placement' => 'about_modal',
            'title' => 'Title',
            'body' => 'Body',
            'enabled' => true,
        ], $overrides));
    }
}
