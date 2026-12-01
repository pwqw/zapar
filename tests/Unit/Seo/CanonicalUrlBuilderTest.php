<?php

namespace Tests\Unit\Seo;

use App\Seo\CanonicalUrlBuilder;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CanonicalUrlBuilderTest extends TestCase
{
    #[Test]
    public function buildAnAbsoluteUrlFromThePathWhenCleanUrlsAreEnabled(): void
    {
        $builder = new CanonicalUrlBuilder(cleanUrlsEnabled: true);

        self::assertSame('http://localhost/albums/abc', $builder->forPath('/albums/abc'));
    }

    #[Test]
    public function discardTheQueryStringAndTheFragment(): void
    {
        $builder = new CanonicalUrlBuilder(cleanUrlsEnabled: true);

        self::assertSame('http://localhost/albums/abc', $builder->forPath('/albums/abc?page=2#tracks'));
    }

    #[Test]
    public function collapseDuplicateSlashes(): void
    {
        $builder = new CanonicalUrlBuilder(cleanUrlsEnabled: true);

        self::assertSame('http://localhost/albums/abc', $builder->forPath('//albums//abc//'));
    }

    #[Test]
    public function buildTheRootUrlForTheRootPath(): void
    {
        $builder = new CanonicalUrlBuilder(cleanUrlsEnabled: true);

        self::assertSame('http://localhost/', $builder->forPath('/'));
    }

    #[Test]
    public function returnNullWhenCleanUrlsAreDisabled(): void
    {
        $builder = new CanonicalUrlBuilder(cleanUrlsEnabled: false);

        self::assertNull($builder->forPath('/albums/abc'));
    }

    #[Test]
    public function returnNullForANullPath(): void
    {
        $builder = new CanonicalUrlBuilder(cleanUrlsEnabled: true);

        self::assertNull($builder->forPath(null));
    }
}
