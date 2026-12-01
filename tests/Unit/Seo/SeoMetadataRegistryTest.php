<?php

namespace Tests\Unit\Seo;

use App\Seo\Contracts\ResolvesSeoMetadata;
use App\Seo\SeoMetadataRegistry;
use App\Values\Seo\SeoMetadata;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SeoMetadataRegistryTest extends TestCase
{
    #[Test]
    public function resolveToNullWithoutResolvers(): void
    {
        $registry = new SeoMetadataRegistry();

        self::assertNull($registry->resolveFor(Request::create('/')));
    }

    #[Test]
    public function preferTheResolverWithTheHighestPriority(): void
    {
        $registry = new SeoMetadataRegistry();
        $lowPriority = $this->resolverReturning(SeoMetadata::make(title: 'Low'));
        $highPriority = $this->resolverReturning(SeoMetadata::make(title: 'High'));

        $registry->register($lowPriority, 0);
        $registry->register($highPriority, 10);

        self::assertSame('High', $registry->resolveFor(Request::create('/'))?->title);
    }

    #[Test]
    public function keepTheRegistrationOrderWhenPrioritiesAreEqual(): void
    {
        $registry = new SeoMetadataRegistry();
        $first = $this->resolverReturning(SeoMetadata::make(title: 'First'));
        $second = $this->resolverReturning(SeoMetadata::make(title: 'Second'));

        $registry->register($first, 0);
        $registry->register($second, 0);

        self::assertSame('First', $registry->resolveFor(Request::create('/'))?->title);
    }

    #[Test]
    public function fallThroughToTheNextResolverWhenOneReturnsNull(): void
    {
        $registry = new SeoMetadataRegistry();
        $empty = $this->resolverReturning(null);
        $metadata = $this->resolverReturning(SeoMetadata::make(title: 'Fallback'));

        $registry->register($empty, 10);
        $registry->register($metadata, 0);

        self::assertSame('Fallback', $registry->resolveFor(Request::create('/'))?->title);
    }

    private function resolverReturning(?SeoMetadata $metadata): ResolvesSeoMetadata
    {
        return new class($metadata) implements ResolvesSeoMetadata {
            public function __construct(
                private readonly ?SeoMetadata $metadata,
            ) {}

            public function resolve(Request $request): ?SeoMetadata
            {
                return $this->metadata;
            }
        };
    }
}
