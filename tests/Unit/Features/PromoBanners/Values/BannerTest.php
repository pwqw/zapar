<?php

namespace Tests\Unit\Features\PromoBanners\Values;

use App\Features\PromoBanners\Values\Banner;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BannerTest extends TestCase
{
    #[Test]
    public function normalizesDefaultsForANewBanner(): void
    {
        $banner = Banner::make(['placement' => 'about_modal', 'title' => 'Title', 'body' => 'Body']);

        self::assertSame('', $banner->id);
        self::assertFalse($banner->enabled);
        self::assertTrue($banner->dismissible);
        self::assertSame('none', $banner->qrMode);
        self::assertSame('all', $banner->audience);
        self::assertNull($banner->linkUrl);
        self::assertNull($banner->linkLabel);
        self::assertNull($banner->image);
        self::assertNull($banner->qrImage);
        self::assertNull($banner->startsAt);
        self::assertNull($banner->endsAt);
    }

    #[Test]
    public function fallsBackToSafeValuesWhenTheEnumsAreUnknown(): void
    {
        $banner = Banner::make([
            'placement' => 'about_modal',
            'title' => 'Title',
            'body' => 'Body',
            'qr_mode' => 'remote',
            'audience' => 'everyone',
            'dismissible' => 'yes',
        ]);

        self::assertSame('none', $banner->qrMode);
        self::assertSame('all', $banner->audience);
        self::assertTrue($banner->dismissible);
    }

    #[Test]
    public function exposesTheAdminShapeWithResolvedImageUrls(): void
    {
        $banner = self::banner();

        $array = $banner->toArray();

        self::assertSame(
            [
                'id',
                'placement',
                'title',
                'body',
                'link_url',
                'link_label',
                'image',
                'image_url',
                'qr_mode',
                'qr_image',
                'qr_image_url',
                'audience',
                'starts_at',
                'ends_at',
                'enabled',
                'dismissible',
                'content_version',
            ],
            array_keys($array),
        );

        self::assertSame(image_storage_url('banner-1.webp'), $array['image_url']);
        self::assertSame(image_storage_url('banner-2.webp'), $array['qr_image_url']);
        self::assertSame('2026-06-01T12:00', $array['starts_at']);
        self::assertSame('guests', $array['audience']);
        self::assertFalse($array['dismissible']);
    }

    #[Test]
    public function exposesTheRuntimeShapeWithoutStorageFields(): void
    {
        self::assertSame(
            [
                'id',
                'placement',
                'title',
                'body',
                'link_url',
                'link_label',
                'image_url',
                'qr_mode',
                'qr_image_url',
                'content_version',
                'dismissible',
            ],
            array_keys(self::banner()->toRuntimeArray()),
        );
    }

    #[Test]
    public function persistsOnlyTheCanonicalFields(): void
    {
        $stored = self::banner()->toStorageArray();

        self::assertArrayNotHasKey('image_url', $stored);
        self::assertArrayNotHasKey('qr_image_url', $stored);
        self::assertArrayNotHasKey('content_version', $stored);
        self::assertSame('banner-1.webp', $stored['image']);
        self::assertSame('2026-06-01T12:00', $stored['starts_at']);
    }

    #[Test]
    public function computesTheContentVersionFromTheVisibleCopyOnly(): void
    {
        self::assertSame(
            sha1('about_modal|Title|Body|https://example.com/app|Read more|banner-1.webp|generated|banner-2.webp'),
            self::banner()->contentVersion(),
        );

        $withoutToggles = Banner::make([
            'placement' => 'about_modal',
            'title' => 'Title',
            'body' => 'Body',
            'link_url' => 'https://example.com/app',
            'link_label' => 'Read more',
            'image' => 'banner-1.webp',
            'qr_mode' => 'generated',
            'qr_image' => 'banner-2.webp',
            'enabled' => false,
            'starts_at' => '2026-06-01T12:00',
            'ends_at' => '2026-07-01T12:00',
            'dismissible' => false,
        ]);

        self::assertSame(self::banner()->contentVersion(), $withoutToggles->contentVersion());

        $changedCopy = Banner::make([
            'placement' => 'about_modal',
            'title' => 'Changed',
            'body' => 'Body',
            'link_url' => 'https://example.com/app',
            'link_label' => 'Read more',
            'image' => 'banner-1.webp',
            'qr_mode' => 'generated',
            'qr_image' => 'banner-2.webp',
        ]);

        self::assertNotSame(self::banner()->contentVersion(), $changedCopy->contentVersion());
    }

    #[Test]
    public function ignoresUnparseableDates(): void
    {
        self::assertNull(Banner::make([
            'placement' => 'about_modal',
            'title' => 'Title',
            'body' => 'Body',
            'starts_at' => 'not a date',
        ])->startsAt);
    }

    private static function banner(): Banner
    {
        return Banner::make([
            'id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
            'placement' => 'about_modal',
            'title' => 'Title',
            'body' => 'Body',
            'link_url' => 'https://example.com/app',
            'link_label' => 'Read more',
            'image' => 'banner-1.webp',
            'qr_mode' => 'generated',
            'qr_image' => 'banner-2.webp',
            'audience' => 'guests',
            'starts_at' => '2026-06-01T12:00',
            'ends_at' => '2026-07-01T12:00',
            'enabled' => true,
            'dismissible' => false,
        ]);
    }
}
