<?php

namespace Tests\Feature\Branding;

use App\Models\Organization;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_admin;
use function Tests\create_user;
use function Tests\minimal_base64_encoded_image;

class BrandingIdentityTest extends TestCase
{
    private const string ENDPOINT = '/api/settings/branding-identity';

    private const string SETTING_KEY = 'branding';

    private const string PNG_DATA_URL_PREFIX = 'data:image/png;base64,';

    #[Test]
    public function putWithoutPermissionReturnsForbiddenAndLeavesSettingUnchanged(): void
    {
        Setting::set(self::SETTING_KEY, ['name' => 'X'], Organization::default());

        $this->putAs(self::ENDPOINT, ['name' => 'Hacked'], create_user())->assertForbidden();

        self::assertSame(['name' => 'X'], Setting::get(self::SETTING_KEY, Organization::default()));
    }

    #[Test]
    public function publicGetReturnsCompleteShapeWithDefaultsWithoutSession(): void
    {
        $response = $this->get(self::ENDPOINT)->assertOk();

        $response->assertJsonStructure([
            'name',
            'description',
            'logo',
            'cover',
            'favicon',
            'favicon_type',
            'share_image',
            'accent_color',
            'has_custom' => ['logo', 'cover', 'favicon', 'share_image'],
        ]);

        self::assertSame(config('app.name'), $response->json('name'));
        self::assertSame(__('app.tagline'), $response->json('description'));
        self::assertNull($response->json('logo'));
        self::assertNull($response->json('cover'));
        self::assertSame(static_url('img/favicon.ico'), $response->json('favicon'));
        self::assertSame(static_url('img/icon.png'), $response->json('share_image'));
        self::assertNull($response->json('accent_color'));
        self::assertSame(
            ['logo' => false, 'cover' => false, 'favicon' => false, 'share_image' => false],
            $response->json('has_custom'),
        );

        foreach (['favicon', 'share_image'] as $urlField) {
            self::assertStringStartsWith('http', (string) $response->json($urlField));
        }
    }

    #[Test]
    public function putStoresNameDescriptionAndAccentColor(): void
    {
        $payload = [
            'name' => 'Koel',
            'description' => 'Music for everyone',
            'accent_color' => '#A1b2C3',
        ];

        $response = $this->putAs(self::ENDPOINT, $payload, create_admin())->assertOk();

        $response->assertJsonPath('name', 'Koel');
        $response->assertJsonPath('description', 'Music for everyone');
        $response->assertJsonPath('accent_color', '#A1b2C3');

        $get = $this->get(self::ENDPOINT)->assertOk();
        $get->assertJsonPath('name', 'Koel');
        $get->assertJsonPath('description', 'Music for everyone');
        $get->assertJsonPath('accent_color', '#A1b2C3');
    }

    #[Test]
    public function putStoresLogoAndCoverBasenamesAndPreservesUnknownSettingKeys(): void
    {
        Setting::set(self::SETTING_KEY, ['name' => 'X', 'unknown_key' => 'keep'], Organization::default());

        $image = minimal_base64_encoded_image();

        $response = $this->putAs(
            self::ENDPOINT,
            ['name' => 'X', 'logo' => $image, 'cover' => $image],
            create_admin(),
        )->assertOk();

        $response->assertJsonPath('has_custom.logo', true);
        $response->assertJsonPath('has_custom.cover', true);

        $logoName = self::basenameFromUrl((string) $response->json('logo'));
        $coverName = self::basenameFromUrl((string) $response->json('cover'));

        self::assertTrue(Storage::disk('images')->exists($logoName));
        self::assertTrue(Storage::disk('images')->exists($coverName));

        $stored = Setting::get(self::SETTING_KEY, Organization::default());
        self::assertIsArray($stored);
        self::assertSame($logoName, $stored['logo']);
        self::assertSame($coverName, $stored['cover']);
        self::assertSame('keep', $stored['unknown_key']);
    }

    #[Test]
    public function putWithoutImageFieldsPreservesStoredImages(): void
    {
        $image = minimal_base64_encoded_image();
        $admin = create_admin();
        $imageFields = ['logo', 'cover', 'favicon', 'share_image'];

        $this->putAs(
            self::ENDPOINT,
            [
                'name' => 'X',
                'logo' => $image,
                'cover' => $image,
                'favicon' => $image,
                'share_image' => $image,
            ],
            $admin,
        )->assertOk();

        $stored = Setting::get(self::SETTING_KEY, Organization::default());
        self::assertIsArray($stored);

        foreach ($imageFields as $field) {
            self::assertArrayHasKey($field, $stored);
        }

        $response = $this->putAs(self::ENDPOINT, ['name' => 'Y', 'accent_color' => '#A1b2C3'], $admin)->assertOk();

        foreach ($imageFields as $field) {
            $response->assertJsonPath(sprintf('has_custom.%s', $field), true);
        }

        $after = Setting::get(self::SETTING_KEY, Organization::default());
        self::assertIsArray($after);

        foreach ($imageFields as $field) {
            self::assertSame($stored[$field], $after[$field]);
        }
    }

    #[Test]
    public function logoAloneFeedsFaviconAndShareImageAndLeavesCoverEmpty(): void
    {
        $response = $this->putAs(
            self::ENDPOINT,
            ['name' => 'X', 'logo' => minimal_base64_encoded_image()],
            create_admin(),
        )->assertOk();

        $logo = $response->json('logo');
        self::assertIsString($logo);
        self::assertStringStartsWith('http', $logo);

        self::assertSame($logo, $response->json('favicon'));
        self::assertSame($logo, $response->json('share_image'));
        self::assertNull($response->json('cover'));

        $response->assertJsonPath('has_custom.logo', true);
        $response->assertJsonPath('has_custom.cover', false);
        $response->assertJsonPath('has_custom.favicon', false);
        $response->assertJsonPath('has_custom.share_image', false);
    }

    #[Test]
    public function faviconIcoIsPreservedByteForByteAndPngFaviconIsAccepted(): void
    {
        $pngBytes = self::decodedMinimalPng();
        $icoBytes = self::buildIcoWithPngPayload($pngBytes);

        $response = $this->putAs(
            self::ENDPOINT,
            ['name' => 'X', 'favicon' => 'data:image/x-icon;base64,' . base64_encode($icoBytes)],
            create_admin(),
        )->assertOk();

        $response->assertJsonPath('favicon_type', 'image/x-icon');

        $icoName = self::basenameFromUrl((string) $response->json('favicon'));
        self::assertSame($icoBytes, Storage::disk('images')->get($icoName));

        $pngResponse = $this->putAs(
            self::ENDPOINT,
            ['name' => 'X', 'favicon' => minimal_base64_encoded_image()],
            create_admin(),
        )->assertOk();

        $pngResponse->assertJsonPath('favicon_type', 'image/png');
    }

    #[Test]
    public function shareImageIsCappedAtMaxWidth1200(): void
    {
        $image = imagecreatetruecolor(1600, 800);
        self::assertNotFalse($image);

        ob_start();
        imagepng($image);
        $png = (string) ob_get_clean();
        imagedestroy($image);

        $response = $this->putAs(
            self::ENDPOINT,
            ['name' => 'X', 'share_image' => self::PNG_DATA_URL_PREFIX . base64_encode($png)],
            create_admin(),
        )->assertOk();

        $response->assertJsonPath('has_custom.share_image', true);

        $name = self::basenameFromUrl((string) $response->json('share_image'));
        $stored = Storage::disk('images')->get($name);
        self::assertIsString($stored);

        $size = getimagesizefromstring($stored);
        self::assertNotFalse($size);
        self::assertLessThanOrEqual(1200, $size[0]);
    }

    #[Test]
    public function nullResetsIndividualImageFieldsToFallbacksAndRemovesStoredKeys(): void
    {
        $image = minimal_base64_encoded_image();
        $admin = create_admin();

        $this
            ->putAs(
                self::ENDPOINT,
                [
                    'name' => 'X',
                    'logo' => $image,
                    'cover' => $image,
                    'favicon' => $image,
                    'share_image' => $image,
                ],
                $admin,
            )
            ->assertOk()
            ->assertJsonPath('has_custom.logo', true);

        $response = $this->putAs(
            self::ENDPOINT,
            ['name' => 'X', 'logo' => null, 'cover' => null, 'favicon' => null, 'share_image' => null],
            $admin,
        )->assertOk();

        $response->assertJsonPath('has_custom.logo', false);
        $response->assertJsonPath('has_custom.cover', false);
        $response->assertJsonPath('has_custom.favicon', false);
        $response->assertJsonPath('has_custom.share_image', false);
        $response->assertJsonPath('logo', null);
        $response->assertJsonPath('cover', null);
        $response->assertJsonPath('favicon', static_url('img/favicon.ico'));
        $response->assertJsonPath('share_image', static_url('img/icon.png'));

        $stored = Setting::get(self::SETTING_KEY, Organization::default());
        self::assertIsArray($stored);

        foreach (['logo', 'cover', 'favicon', 'share_image'] as $field) {
            self::assertArrayNotHasKey($field, $stored);
        }
    }

    #[Test]
    public function invalidImageReturns422AndLeavesSettingUnchanged(): void
    {
        Setting::set(self::SETTING_KEY, ['name' => 'Keep', 'logo' => 'existing.png'], Organization::default());

        $admin = create_admin();

        $this
            ->putAs(
                self::ENDPOINT,
                ['name' => 'Keep', 'logo' => self::PNG_DATA_URL_PREFIX . base64_encode('not an image')],
                $admin,
            )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['logo']);

        $stored = Setting::get(self::SETTING_KEY, Organization::default());
        self::assertIsArray($stored);
        self::assertSame('Keep', $stored['name']);
        self::assertSame('existing.png', $stored['logo']);

        $this
            ->putAs(self::ENDPOINT, ['name' => 'Keep', 'favicon' => 'not an image'], $admin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['favicon']);

        $stored = Setting::get(self::SETTING_KEY, Organization::default());
        self::assertIsArray($stored);
        self::assertSame('existing.png', $stored['logo']);
    }

    #[Test]
    public function invalidAccentColorReturns422(): void
    {
        $admin = create_admin();

        foreach (['orange', '#12'] as $color) {
            $this
                ->putAs(self::ENDPOINT, ['name' => 'X', 'accent_color' => $color], $admin)
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['accent_color']);
        }
    }

    private static function basenameFromUrl(string $url): string
    {
        return basename((string) parse_url($url, PHP_URL_PATH));
    }

    private static function decodedMinimalPng(): string
    {
        $png = base64_decode(substr(minimal_base64_encoded_image(), strlen(self::PNG_DATA_URL_PREFIX)), true);
        self::assertNotFalse($png);

        return $png;
    }

    private static function buildIcoWithPngPayload(string $pngBytes, int $width = 16, int $height = 16): string
    {
        $header = "\x00\x00\x01\x00\x01\x00";
        $directoryEntry = pack('CCCCvvVV', $width, $height, 0, 0, 1, 32, strlen($pngBytes), strlen($header) + 16);

        return $header . $directoryEntry . $pngBytes;
    }
}
