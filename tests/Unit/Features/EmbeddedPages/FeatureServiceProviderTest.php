<?php

namespace Tests\Unit\Features\EmbeddedPages;

use App\Features\EmbeddedPages\Csp\EmbeddedPagesCsp;
use App\Features\EmbeddedPages\FeatureServiceProvider;
use App\Features\Support\Csp\CspDirectiveRegistry;
use App\Models\Setting;
use App\Services\SettingService;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class FeatureServiceProviderTest extends TestCase
{
    #[Test]
    public function derivesDeduplicatedOriginsFromTheConfiguredPages(): void
    {
        Setting::set('embedded_pages', [
            self::page('pub', 'https://docs.google.com/document/d/x/pub'),
            self::page('otro', 'https://docs.google.com/otro'),
            self::page('port', 'https://example.org:8443/doc'),
            self::page('ftp', 'ftp://example.org/doc'),
            self::page('no-url', null),
        ]);

        $csp = $this->app->make(EmbeddedPagesCsp::class);
        $expected = ['https://docs.google.com', 'https://example.org:8443'];

        self::assertSame($expected, $csp->frameSources());
        self::assertSame(['frame-src' => $expected], $csp->directives());
    }

    #[Test]
    public function addsNoDirectiveWhenNoPageIsConfigured(): void
    {
        Setting::set('embedded_pages', []);

        $csp = $this->app->make(EmbeddedPagesCsp::class);

        self::assertSame([], $csp->frameSources());
        self::assertSame([], $csp->directives());
    }

    #[Test]
    public function addsNoSourcesWhenTheSettingCannotBeRead(): void
    {
        $settingService = $this->mock(SettingService::class);
        $settingService->shouldReceive('settingGroup')->andThrow(new RuntimeException('settings table missing'));

        $csp = new EmbeddedPagesCsp($settingService);

        self::assertSame([], $csp->frameSources());
        self::assertSame([], $csp->directives());
    }

    #[Test]
    public function addsNoSourcesForWildcardHosts(): void
    {
        Setting::set('embedded_pages', [
            self::page('wildcard-sub', 'https://*.example.org/x'),
            self::page('wildcard-all', 'https://*'),
        ]);

        $csp = $this->app->make(EmbeddedPagesCsp::class);

        self::assertSame([], $csp->frameSources());
    }

    #[Test]
    public function normalizesUppercaseHostsWithoutDuplication(): void
    {
        Setting::set('embedded_pages', [
            self::page('pub', 'https://docs.google.com/document/d/x/pub'),
            self::page('upper', 'HTTPS://Docs.Google.COM/document/d/y'),
        ]);

        $csp = $this->app->make(EmbeddedPagesCsp::class);

        self::assertSame(['https://docs.google.com'], $csp->frameSources());
    }

    #[Test]
    public function registersTheExactOriginsOnTheContentSecurityPolicy(): void
    {
        Setting::set('embedded_pages', [
            self::page('pub', 'https://docs.google.com/document/d/x/pub'),
            self::page('port', 'https://example.org:8443/doc'),
        ]);

        $registry = new CspDirectiveRegistry();

        (new FeatureServiceProvider($this->app))->cspDirectives($registry);

        $frameSrc = self::frameSrcOf($registry->toHeader('nonce'));

        self::assertSame('frame-src https://docs.google.com https://example.org:8443', $frameSrc);
        self::assertStringNotContainsString('*', $frameSrc);
        self::assertStringEndsNotWith('https:', $frameSrc);
    }

    /** @return array{title: string, slug: string, embed_url: ?string, back_url: ?string} */
    private static function page(string $slug, ?string $embedUrl): array
    {
        return [
            'title' => ucfirst($slug),
            'slug' => $slug,
            'embed_url' => $embedUrl,
            'back_url' => null,
        ];
    }

    private static function frameSrcOf(string $header): string
    {
        foreach (explode('; ', $header) as $directive) {
            if (str_starts_with($directive, 'frame-src ')) {
                return $directive;
            }
        }

        self::fail('The Content-Security-Policy header has no frame-src directive.');
    }
}
