<?php

namespace Tests\Integration\KoelPlus\Services;

use App\Models\Organization;
use App\Models\Setting;
use App\Services\SettingService;
use App\Values\Branding;
use PHPUnit\Framework\Attributes\Test;
use Tests\PlusTestCase;

class SettingServiceTest extends PlusTestCase
{
    private SettingService $service;

    public function setUp(): void
    {
        parent::setUp();

        $this->service = app(SettingService::class);
    }

    #[Test]
    public function getBrandingForPlusEdition(): void
    {
        $branding = $this->service->getBranding(Organization::default());

        self::assertSame('Koel', $branding->name);
        self::assertNull($branding->logo);
        self::assertNull($branding->cover);

        Setting::set(
            'branding',
            Branding::make(
                name: 'Test Branding',
                logo: 'test-logo.png',
                cover: 'test-cover.png',
                favicon: 'test-favicon.ico',
                description: 'Test description',
                shareImage: 'test-share.png',
                accentColor: '#0f766e',
            )->toArray(),
            Organization::default(),
        );

        $branding = $this->service->getBranding(Organization::default());

        self::assertSame('Test Branding', $branding->name);
        self::assertSame(image_storage_url('test-logo.png'), $branding->logo);
        self::assertSame(image_storage_url('test-cover.png'), $branding->cover);
        self::assertSame(image_storage_url('test-favicon.ico'), $branding->favicon);
        self::assertSame('Test description', $branding->description);
        self::assertSame(image_storage_url('test-share.png'), $branding->shareImage);
        self::assertSame('#0f766e', $branding->accentColor);
    }
}
