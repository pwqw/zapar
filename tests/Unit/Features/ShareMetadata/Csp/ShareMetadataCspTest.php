<?php

namespace Tests\Unit\Features\ShareMetadata\Csp;

use App\Features\ShareMetadata\Csp\ShareMetadataCsp;
use App\Features\Support\Csp\CspDirectiveRegistry;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ShareMetadataCspTest extends TestCase
{
    #[Test]
    public function registerTheExactAndDeduplicatedImageOrigins(): void
    {
        $csp = new ShareMetadataCsp(
            appUrl: 'https://music.example.com/app',
            imageStorageUrl: 'https://cdn.example.com:8443/images/',
            cdnUrl: 'https://music.example.com',
        );

        $registry = new CspDirectiveRegistry();
        $registry->register('share-metadata', 'img-src', $csp->imageSources());

        $sources = $registry->directives()['img-src'];

        self::assertSame(["'self'", 'data:', 'https://music.example.com', 'https://cdn.example.com:8443'], $sources);

        foreach ($sources as $source) {
            self::assertStringNotContainsString('/', (string) preg_replace('#^[a-z]+://#', '', $source));
        }

        self::assertNotContains('*', $sources);
        self::assertNotContains('https:', $sources);
    }

    #[Test]
    public function dropImageSourcesThatAreNotExactWebOrigins(): void
    {
        $csp = new ShareMetadataCsp(appUrl: '*', imageStorageUrl: 'https:', cdnUrl: 'ftp://files.example.com');

        self::assertSame(["'self'"], $csp->imageSources());
    }
}
