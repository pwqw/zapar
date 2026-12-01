<?php

namespace Tests\Feature\Branding;

use App\Models\Organization;
use App\Models\Setting;
use App\Values\Branding;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BrandingPayloadTest extends TestCase
{
    #[Test]
    public function pageExposesTheCompleteCustomBrandingPayloadWithoutSession(): void
    {
        Setting::set(
            'branding',
            Branding::make(
                name: 'Little Bird',
                logo: 'test-logo.png',
                cover: 'test-cover.jpg',
                favicon: 'test-favicon.ico',
                description: 'A tiny radio',
                shareImage: 'test-share.png',
                accentColor: '#0f766e',
            )->toArray(),
            Organization::default(),
        );

        $response = $this->withoutVite()->get('/')->assertOk();

        $response->assertSee(
            sprintf('"branding":%s,"gravatar"', json_encode([
                'name' => 'Little Bird',
                'logo' => image_storage_url('test-logo.png'),
                'cover' => image_storage_url('test-cover.jpg'),
                'favicon' => image_storage_url('test-favicon.ico'),
                'description' => 'A tiny radio',
                'share_image' => image_storage_url('test-share.png'),
                'accent_color' => '#0f766e',
            ])),
            false,
        );
    }

    #[Test]
    public function defaultPayloadKeepsTheConfiguredNameAndOmitsImageFallbacks(): void
    {
        $response = $this->withoutVite()->get('/')->assertOk();

        $response->assertSee(
            sprintf('"branding":%s,"gravatar"', json_encode([
                'name' => config('app.name'),
                'logo' => null,
                'cover' => null,
            ])),
            false,
        );
    }
}
