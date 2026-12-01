<?php

namespace Tests\Integration\Services;

use App\Models\Organization;
use App\Models\Setting;
use App\Services\SettingService;
use App\Settings\SettingGroupRegistry;
use App\Values\Branding;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fakes\FakeSettingGroup;
use Tests\TestCase;

class SettingServiceTest extends TestCase
{
    private SettingService $service;

    public function setUp(): void
    {
        parent::setUp();

        $this->service = app(SettingService::class);
    }

    #[Test]
    public function getBrandingForCommunityEdition(): void
    {
        $defaultBranding = $this->service->getBranding(Organization::default());

        self::assertSame('Koel', $defaultBranding->name);
        self::assertNull($defaultBranding->logo);
        self::assertNull($defaultBranding->cover);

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

    #[Test]
    public function updateMediaPath(): void
    {
        $this->service->updateMediaPath('/foo/bar/');

        self::assertSame('/foo/bar', Setting::get('media_path'));
    }

    #[Test]
    public function updateMediaPathCollapsesRepeatedSeparators(): void
    {
        $this->service->updateMediaPath('//foo///bar//');

        self::assertSame('/foo/bar', Setting::get('media_path'));
    }

    #[Test]
    public function updateMediaPathPreservesRoot(): void
    {
        $this->service->updateMediaPath('///');

        self::assertSame('/', Setting::get('media_path'));
    }

    #[Test]
    public function updateASettingGroupWithAValidPayload(): void
    {
        app(SettingGroupRegistry::class)->add(new FakeSettingGroup('fake', ['enabled' => false]));

        $values = $this->service->updateSettingGroup('fake', ['enabled' => true, 'ignored' => 'value']);

        self::assertSame(['enabled' => true], $values);
        self::assertSame(['enabled' => true], $this->service->settingGroup('fake')->read());
    }

    #[Test]
    public function rejectAnInvalidSettingGroupPayload(): void
    {
        app(SettingGroupRegistry::class)->add(new FakeSettingGroup('fake', ['enabled' => false]));

        try {
            $this->service->updateSettingGroup('fake', ['enabled' => 'not-a-boolean']);
            self::fail('The invalid payload was accepted.');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('enabled', $e->errors());
        }

        self::assertSame(['enabled' => false], $this->service->settingGroup('fake')->read());
    }
}
