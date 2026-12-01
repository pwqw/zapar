<?php

namespace Tests\Feature\Branding;

use App\Models\Organization;
use App\Models\Setting;
use App\Seo\SeoMetadataRegistry;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

use function Tests\create_admin;
use function Tests\minimal_base64_encoded_image;

class BrandingSeoResolverTest extends TestCase
{
    private const string ENDPOINT = '/api/settings/branding-identity';

    #[Test]
    public function resolvesNothingForNeutralSite(): void
    {
        Setting::set('branding', null, Organization::default());

        self::assertNull(app(SeoMetadataRegistry::class)->resolveFor(request()));

        $this->withoutVite()->get('/')->assertOk()->assertDontSee('og:', false)->assertDontSee('twitter:', false);
    }

    #[Test]
    public function resolvesSeoMetadataWithCustomShareImage(): void
    {
        $name = 'Koel';
        $description = 'Music for everyone';

        $response = $this->putAs(
            self::ENDPOINT,
            ['name' => $name, 'description' => $description, 'share_image' => minimal_base64_encoded_image()],
            create_admin(),
        )->assertOk();

        $shareImage = (string) $response->json('share_image');

        $metadata = app(SeoMetadataRegistry::class)->resolveFor(request());

        self::assertNotNull($metadata);
        self::assertSame($name, $metadata->title);
        self::assertSame($description, $metadata->description);
        self::assertSame($name, $metadata->siteName);
        self::assertSame($shareImage, $metadata->imageUrl);
        self::assertStringStartsWith('http', (string) $metadata->imageUrl);
        self::assertSame($name, $metadata->imageAlt);
        self::assertSame('summary_large_image', $metadata->twitterCard);
        self::assertSame(app()->getLocale(), $metadata->locale);

        $this
            ->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertSee('<meta property="og:image" content="' . $shareImage . '">', false);
    }

    #[Test]
    public function resolvesSeoMetadataWithCustomNameOnly(): void
    {
        Setting::set('branding', ['name' => 'X'], Organization::default());

        $metadata = app(SeoMetadataRegistry::class)->resolveFor(request());

        self::assertNotNull($metadata);
        self::assertSame('X', $metadata->title);
        self::assertSame('X', $metadata->siteName);
        self::assertSame(static_url('img/icon.png'), $metadata->imageUrl);
        self::assertSame(__('app.tagline'), $metadata->description);
    }

    #[Test]
    public function resolvesSeoMetadataToNullWhenStoredNameIsTheAppDefault(): void
    {
        $this->putAs(self::ENDPOINT, ['name' => (string) config('app.name')], create_admin())->assertOk();

        self::assertNull(app(SeoMetadataRegistry::class)->resolveFor(request()));

        $this->withoutVite()->get('/')->assertOk()->assertDontSee('og:', false)->assertDontSee('twitter:', false);
    }

    #[Test]
    public function resolvesShareImageFromLogoWhenOnlyLogoIsDefined(): void
    {
        $response = $this->putAs(
            self::ENDPOINT,
            ['name' => (string) config('app.name'), 'logo' => minimal_base64_encoded_image()],
            create_admin(),
        )->assertOk();

        $logo = (string) $response->json('logo');

        $metadata = app(SeoMetadataRegistry::class)->resolveFor(request());

        self::assertNotNull($metadata);
        self::assertSame($logo, $metadata->imageUrl);
        self::assertSame((string) config('app.name'), $metadata->imageAlt);

        $this
            ->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertSee('<meta property="og:image" content="' . $logo . '">', false);
    }
}
