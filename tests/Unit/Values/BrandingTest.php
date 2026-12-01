<?php

namespace Tests\Unit\Values;

use App\Values\Branding;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    #[Test]
    public function fallsBackToTheApplicationNameWithNoNewFields(): void
    {
        config(['app.name' => 'My Koel']);

        $branding = Branding::make();

        self::assertSame('My Koel', $branding->name);
        self::assertNull($branding->favicon);
        self::assertNull($branding->description);
        self::assertNull($branding->shareImage);
        self::assertNull($branding->accentColor);
    }

    #[Test]
    public function mapSettingsAndResolveRelativeImages(): void
    {
        config(['filesystems.disks.images.url' => 'https://img.example.com']);

        $branding = Branding::fromArray([
            'name' => 'Little Bird',
            'logo' => 'logo.png',
            'cover' => 'cover.png',
            'favicon' => 'favicon.ico',
            'description' => 'A tiny radio',
            'share_image' => 'share.png',
            'accent_color' => '#0f766e',
        ]);

        self::assertSame('Little Bird', $branding->name);
        self::assertSame('https://img.example.com/logo.png', $branding->logo);
        self::assertSame('https://img.example.com/cover.png', $branding->cover);
        self::assertSame('https://img.example.com/favicon.ico', $branding->favicon);
        self::assertSame('A tiny radio', $branding->description);
        self::assertSame('https://img.example.com/share.png', $branding->shareImage);
        self::assertSame('#0f766e', $branding->accentColor);
    }

    #[Test]
    public function leaveAbsoluteImageUrlsUntouched(): void
    {
        $branding = Branding::fromArray([
            'favicon' => 'https://cdn.example.com/favicon.ico',
            'share_image' => 'https://cdn.example.com/share.png',
        ]);

        self::assertSame('https://cdn.example.com/favicon.ico', $branding->favicon);
        self::assertSame('https://cdn.example.com/share.png', $branding->shareImage);
    }

    #[Test]
    public function alwaysIncludeTheOriginalKeysAndOnlyTheNewOnesThatAreSet(): void
    {
        $minimal = Branding::make(name: 'Little Bird')->toArray();

        self::assertSame(
            [
                'name' => 'Little Bird',
                'logo' => null,
                'cover' => null,
            ],
            $minimal,
        );

        $full = Branding::make(
            name: 'Little Bird',
            favicon: 'favicon.ico',
            description: 'A tiny radio',
            shareImage: 'share.png',
            accentColor: '#0f766e',
        )->toArray();

        self::assertArrayHasKey('favicon', $full);
        self::assertArrayHasKey('description', $full);
        self::assertArrayHasKey('share_image', $full);
        self::assertArrayHasKey('accent_color', $full);
        self::assertSame(image_storage_url('favicon.ico'), $full['favicon']);
        self::assertSame('A tiny radio', $full['description']);
        self::assertSame(image_storage_url('share.png'), $full['share_image']);
        self::assertSame('#0f766e', $full['accent_color']);
    }

    #[Test]
    public function preserveTheNewFieldsAcrossImmutableUpdates(): void
    {
        $branding = Branding::make(
            name: 'Little Bird',
            logo: 'logo.png',
            cover: 'cover.png',
            favicon: 'favicon.ico',
            description: 'A tiny radio',
            shareImage: 'share.png',
            accentColor: '#0f766e',
        );

        foreach ([
            $branding->withLogo('other-logo.png'),
            $branding->withName('Another Bird'),
            $branding->withCover('other-cover.png'),
            $branding->withoutLogo(),
            $branding->withoutCover(),
        ] as $updated) {
            self::assertSame(image_storage_url('favicon.ico'), $updated->favicon);
            self::assertSame('A tiny radio', $updated->description);
            self::assertSame(image_storage_url('share.png'), $updated->shareImage);
            self::assertSame('#0f766e', $updated->accentColor);
        }
    }

    #[Test]
    public function omitUnsetNewKeysFromTheArray(): void
    {
        $branding = Branding::make(name: 'Little Bird');

        self::assertArrayNotHasKey('favicon', $branding->toArray());
        self::assertArrayNotHasKey('description', $branding->toArray());
        self::assertArrayNotHasKey('share_image', $branding->toArray());
        self::assertArrayNotHasKey('accent_color', $branding->toArray());
    }

    #[Test]
    public function keepOnlyAValidHexAccentColor(): void
    {
        self::assertSame('#0f7', Branding::make(accentColor: '#0f7')->accentColor);
        self::assertSame('#A1B2C3', Branding::make(accentColor: '#A1B2C3')->accentColor);

        foreach (['orange', '#12345', '#1234567', '0f766e', ''] as $invalidAccentColor) {
            $branding = Branding::make(accentColor: $invalidAccentColor);

            self::assertNull($branding->accentColor);
            self::assertArrayNotHasKey('accent_color', $branding->toArray());
        }
    }
}
