<?php

namespace Tests\Feature\Http\Middleware;

use App\Http\Middleware\SetLocaleFromBrowser;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class SetLocaleFromBrowserTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();

        app()->setLocale('en');
    }

    #[Test]
    #[DataProvider('acceptLanguageProvider')]
    public function setTheLocaleFromTheBrowserPreferences(string $acceptLanguage, string $expectedLocale): void
    {
        $middleware = new SetLocaleFromBrowser();
        $request = Request::create('/', server: ['HTTP_ACCEPT_LANGUAGE' => $acceptLanguage]);

        $middleware->handle($request, static fn (): Response => new Response());

        self::assertSame($expectedLocale, app()->getLocale());
    }

    #[Test]
    public function keepTheDefaultLocaleWithoutAnAcceptLanguageHeader(): void
    {
        $middleware = new SetLocaleFromBrowser();

        $middleware->handle(Request::create('/'), static fn (): Response => new Response());

        self::assertSame('en', app()->getLocale());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function acceptLanguageProvider(): array
    {
        return [
            'exact language' => ['es', 'es'],
            'regional variant' => ['es-ES,es;q=0.9', 'es'],
            'quality beats position' => ['en;q=0.4,es;q=0.9', 'es'],
            'underscore variant' => ['es_MX', 'es'],
            'unsupported language' => ['fr-FR,fr;q=0.9', 'en'],
            'malformed header' => ['', 'en'],
        ];
    }
}
