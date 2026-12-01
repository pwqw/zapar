<?php

namespace Tests\Unit\Features\Support\Csp;

use App\Features\Support\Csp\CspDirectiveRegistry;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CspDirectiveRegistryTest extends TestCase
{
    #[Test]
    public function shipsTheBaselineDirectives(): void
    {
        $directives = (new CspDirectiveRegistry())->directives();

        self::assertSame(
            [
                'default-src',
                'script-src',
                'style-src',
                'img-src',
                'font-src',
                'connect-src',
                'object-src',
                'base-uri',
                'form-action',
            ],
            array_keys($directives),
        );

        self::assertContains("'self'", $directives['script-src']);
    }

    #[Test]
    public function mergesAndDeduplicatesSourcesInRegistrationOrder(): void
    {
        $registry = new CspDirectiveRegistry();

        $registry->register('demo', 'img-src', ['https://a.example', 'data:']);
        $registry->register('demo', 'img-src', ['https://b.example', 'https://a.example']);

        self::assertSame(
            ["'self'", 'data:', 'https://a.example', 'https://b.example'],
            $registry->directives()['img-src'],
        );
    }

    #[Test]
    public function rejectsAnInvalidDirectiveName(): void
    {
        $registry = new CspDirectiveRegistry();

        foreach (['Script_Src', '1bad', '-x'] as $directive) {
            try {
                $registry->register('demo', $directive, "'self'");
                self::fail(sprintf('Directive "%s" should have been rejected.', $directive));
            } catch (InvalidArgumentException $e) {
                self::assertStringContainsString('demo', $e->getMessage());
            }
        }
    }

    #[Test]
    public function buildsTheHeaderWithASingleNonceInScriptSrc(): void
    {
        $registry = new CspDirectiveRegistry();

        self::assertStringContainsString("script-src 'self' 'nonce-abc'", $registry->toHeader('abc'));
        self::assertSame(1, substr_count($registry->toHeader('abc'), "'nonce-abc'"));
    }

    #[Test]
    public function buildsTheHeaderWithoutMutatingTheRegisteredDirectives(): void
    {
        $registry = new CspDirectiveRegistry();

        $registry->toHeader('abc');

        self::assertSame(["'self'"], $registry->directives()['script-src']);
    }

    #[Test]
    public function omitsADirectiveWithoutSources(): void
    {
        $registry = new CspDirectiveRegistry();
        $registry->register('demo', 'media-src', []);

        self::assertArrayNotHasKey('media-src', $registry->directives());
        self::assertStringNotContainsString('media-src', $registry->toHeader('abc'));
    }
}
