<?php

namespace Tests\Feature\PromoBanners;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\PromoBanners\Concerns\BuildsPromoBanners;
use Tests\TestCase;

use function Tests\create_admin;
use function Tests\minimal_base64_encoded_image;

class PromoBannersImagesTest extends TestCase
{
    use BuildsPromoBanners;

    private const string ENDPOINT = '/api/settings/promo-banners';

    #[Test]
    public function storesADataUrlAndDeletesThePreviousFileWhenReplacedOrRemoved(): void
    {
        $admin = create_admin();

        $created = $this->putAs(
            self::ENDPOINT,
            ['banners' => [self::bannerRow(['id' => null, 'image' => minimal_base64_encoded_image()])]],
            $admin,
        )->assertOk();

        $id = (string) $created->json('banners.0.id');
        $firstImage = (string) $created->json('banners.0.image');

        self::assertStringStartsWith('banner-', $firstImage);
        self::assertTrue(Storage::disk('images')->exists($firstImage));
        self::assertStringStartsWith('http', (string) $created->json('banners.0.image_url'));

        $replaced = $this->putAs(
            self::ENDPOINT,
            ['banners' => [self::bannerRow(['id' => $id, 'image' => minimal_base64_encoded_image()])]],
            $admin,
        )->assertOk();

        $secondImage = (string) $replaced->json('banners.0.image');

        self::assertNotSame($firstImage, $secondImage);
        self::assertTrue(Storage::disk('images')->exists($secondImage));
        self::assertFalse(Storage::disk('images')->exists($firstImage));

        $removed = $this->putAs(
            self::ENDPOINT,
            ['banners' => [self::bannerRow(['id' => $id, 'image' => ''])]],
            $admin,
        )->assertOk();

        $removed->assertJsonPath('banners.0.image', null)->assertJsonPath('banners.0.image_url', null);
        self::assertFalse(Storage::disk('images')->exists($secondImage));
    }

    #[Test]
    public function keepsAStoredFileNameSentBackOnSave(): void
    {
        $admin = create_admin();

        $created = $this->putAs(
            self::ENDPOINT,
            ['banners' => [self::bannerRow(['id' => null, 'image' => minimal_base64_encoded_image()])]],
            $admin,
        )->assertOk();

        $id = (string) $created->json('banners.0.id');
        $image = (string) $created->json('banners.0.image');

        $saved = $this->putAs(
            self::ENDPOINT,
            ['banners' => [self::bannerRow(['id' => $id, 'image' => $image])]],
            $admin,
        )->assertOk();

        $saved->assertJsonPath('banners.0.image', $image);
        self::assertSame($created->json('banners.0.content_version'), $saved->json('banners.0.content_version'));
        self::assertTrue(Storage::disk('images')->exists($image));
    }

    #[Test]
    public function deletesImagesOfBannersRemovedFromTheList(): void
    {
        $admin = create_admin();

        $created = $this->putAs(
            self::ENDPOINT,
            ['banners' => [self::bannerRow(['id' => null, 'image' => minimal_base64_encoded_image()])]],
            $admin,
        )->assertOk();

        $image = (string) $created->json('banners.0.image');

        $this
            ->putAs(self::ENDPOINT, ['banners' => []], $admin)
            ->assertOk()
            ->assertExactJson(['banners' => [], 'deactivatedIds' => []]);

        self::assertFalse(Storage::disk('images')->exists($image));
        self::assertNull(Setting::get('banners'));
    }

    #[Test]
    public function storesTheUploadedQrImage(): void
    {
        $response = $this->putAs(
            self::ENDPOINT,
            [
                'banners' => [
                    self::bannerRow([
                        'id' => null,
                        'qr_mode' => 'uploaded',
                        'qr_image' => minimal_base64_encoded_image(),
                    ]),
                ],
            ],
            create_admin(),
        )->assertOk();

        $qrImage = (string) $response->json('banners.0.qr_image');

        self::assertStringStartsWith('banner-', $qrImage);
        self::assertTrue(Storage::disk('images')->exists($qrImage));
        self::assertStringStartsWith('http', (string) $response->json('banners.0.qr_image_url'));
    }
}
