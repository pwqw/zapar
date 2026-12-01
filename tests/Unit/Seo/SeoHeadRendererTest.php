<?php

namespace Tests\Unit\Seo;

use App\Seo\CanonicalUrlBuilder;
use App\Seo\Contracts\ResolvesSeoMetadata;
use App\Seo\SeoHeadRenderer;
use App\Seo\SeoMetadataRegistry;
use App\Values\Seo\SeoMetadata;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SeoHeadRendererTest extends TestCase
{
    #[Test]
    public function resolveTheRegistryOnceAcrossTitleAndHead(): void
    {
        $resolver = new class implements ResolvesSeoMetadata {
            public int $resolutions = 0;

            public function resolve(Request $request): SeoMetadata
            {
                $this->resolutions++;

                return SeoMetadata::make(title: 'Rock & Roll <Live>');
            }
        };

        $registry = new SeoMetadataRegistry();
        $registry->register($resolver);

        $renderer = new SeoHeadRenderer($registry, new CanonicalUrlBuilder(cleanUrlsEnabled: true));
        $request = Request::create('/');

        $title = $renderer->title($request, 'fallback');
        $renderer->head($request);

        self::assertSame(1, $resolver->resolutions);
        self::assertSame('Rock & Roll <Live>', $title);
    }
}
