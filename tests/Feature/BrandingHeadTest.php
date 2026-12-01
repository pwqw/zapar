<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Setting;
use App\Values\Branding;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BrandingHeadTest extends TestCase
{
    #[Test]
    public function defaultInstallRendersTheUpstreamHead(): void
    {
        $response = $this->withoutVite()->get('/')->assertOk();

        $response->assertSee(
            sprintf('<link rel="icon" type="image/x-icon" href="%s" />', static_url('img/favicon.ico')),
            false,
        );
        $response->assertSee(sprintf('<link rel="icon" href="%s">', static_url('img/icon.png')), false);
        $response->assertSee(sprintf('<link rel="apple-touch-icon" href="%s">', static_url('img/icon.png')), false);
        $response->assertSee('<meta name="theme-color" content="#111111">', false);
        $response->assertSee('<meta name="msapplication-navbutton-color" content="#111111">', false);
        $response->assertDontSee('--color-highlight', false);
        $response->assertSee(sprintf('<html lang="%s">', app()->getLocale()), false);
        $response->assertSee('"branding":{"name":"Koel","logo":null,"cover":null},"gravatar"', false);
    }

    #[Test]
    public function configuredBrandingPrefersTheFaviconAndAppliesTheAccentColor(): void
    {
        Setting::set(
            'branding',
            Branding::make(
                name: 'Little Bird',
                logo: 'test-logo.png',
                favicon: 'test-favicon.ico',
                description: 'A tiny radio',
                shareImage: 'test-share.png',
                accentColor: '#0f766e',
            )->toArray(),
            Organization::default(),
        );

        $response = $this->withoutVite()->get('/')->assertOk();

        $response->assertSee(
            sprintf('<link rel="icon" type="image/x-icon" href="%s" />', image_storage_url('test-favicon.ico')),
            false,
        );
        $response->assertSee(sprintf('<link rel="icon" href="%s">', image_storage_url('test-favicon.ico')), false);
        $response->assertSee(
            sprintf('<link rel="apple-touch-icon" href="%s">', image_storage_url('test-logo.png')),
            false,
        );
        $response->assertSee('<meta name="theme-color" content="#0f766e">', false);
        $response->assertSee('<meta name="msapplication-navbutton-color" content="#0f766e">', false);

        $response->assertSee(
            sprintf(
                '<html lang="%s" style="--color-highlight: #0f766e; --color-highlight-fg: #ffffff">',
                app()->getLocale(),
            ),
            false,
        );

        $response->assertSee(sprintf('"share_image":%s', json_encode(image_storage_url('test-share.png'))), false);
        $response->assertSee('"description":"A tiny radio"', false);
        $response->assertSee('"accent_color":"#0f766e"', false);

        self::assertSame(image_storage_url('test-favicon.ico'), koel_branding('favicon'));
        self::assertSame('A tiny radio', koel_branding('description'));
        self::assertSame(image_storage_url('test-share.png'), koel_branding('share_image'));
        self::assertSame('#0f766e', koel_branding('accent_color'));
        self::assertSame('Little Bird', koel_branding()->name);
    }

    #[Test]
    public function unsupportedAccentColorRendersNoAccentDeclarations(): void
    {
        Setting::set('branding', ['name' => 'Koel', 'accent_color' => 'orange'], Organization::default());

        $response = $this->withoutVite()->get('/')->assertOk();

        $response->assertSee('<meta name="theme-color" content="#111111">', false);
        $response->assertSee('<meta name="msapplication-navbutton-color" content="#111111">', false);
        $response->assertDontSee('--color-highlight', false);
        $response->assertDontSee('"accent_color"', false);
        $response->assertSee(sprintf('<html lang="%s">', app()->getLocale()), false);
    }

    #[Test]
    public function orangeAccentColorRendersAWcagReadableForeground(): void
    {
        Setting::set('branding', Branding::make(accentColor: '#f1661b')->toArray(), Organization::default());

        $response = $this->withoutVite()->get('/')->assertOk();

        $response->assertSee(
            sprintf(
                '<html lang="%s" style="--color-highlight: #f1661b; --color-highlight-fg: #111111">',
                app()->getLocale(),
            ),
            false,
        );
    }

    #[Test]
    public function faviconOnlyBrandingFallsBackForEveryIcon(): void
    {
        Setting::set('branding', Branding::make(favicon: 'test-favicon.ico')->toArray(), Organization::default());

        $response = $this->withoutVite()->get('/')->assertOk();

        $response->assertSee(
            sprintf('<link rel="icon" type="image/x-icon" href="%s" />', image_storage_url('test-favicon.ico')),
            false,
        );
        $response->assertSee(sprintf('<link rel="icon" href="%s">', image_storage_url('test-favicon.ico')), false);
        $response->assertSee(
            sprintf('<link rel="apple-touch-icon" href="%s">', image_storage_url('test-favicon.ico')),
            false,
        );
        $response->assertSee('<meta name="theme-color" content="#111111">', false);
        $response->assertDontSee('--color-highlight', false);
    }

    #[Test]
    public function logoOnlyBrandingFillsTheFaviconLinks(): void
    {
        Setting::set('branding', Branding::make(logo: 'test-logo.png')->toArray(), Organization::default());

        $response = $this->withoutVite()->get('/')->assertOk();

        $response->assertSee(
            sprintf('<link rel="icon" type="image/x-icon" href="%s" />', image_storage_url('test-logo.png')),
            false,
        );
        $response->assertSee(sprintf('<link rel="icon" href="%s">', image_storage_url('test-logo.png')), false);
        $response->assertSee(
            sprintf('<link rel="apple-touch-icon" href="%s">', image_storage_url('test-logo.png')),
            false,
        );
    }
}
