<?php

namespace Tests\Feature\Seo;

use App\Seo\Contracts\ResolvesSeoMetadata;
use App\Seo\SeoMetadataRegistry;
use App\Values\Seo\SeoMetadata;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SeoHeadTest extends TestCase
{
    #[Test]
    public function renderTheNeutralHeadWhenNoResolverProvidesMetadata(): void
    {
        $this
            ->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertSee('<title>' . e(config('app.name')) . '</title>', false)
            ->assertSee('<meta name="description" content="' . e(__('app.tagline')) . '">', false)
            ->assertDontSee('og:', false)
            ->assertDontSee('twitter:', false)
            ->assertDontSee('rel="canonical"', false)
            ->assertDontSee('name="robots"', false);
    }

    #[Test]
    public function renderResolverMetadataAsHeadTags(): void
    {
        config(['koel.clean_urls.enabled' => true]);

        $this->registerResolver(SeoMetadata::make(
            title: 'Album Title',
            description: 'Album description',
            canonicalPath: '/albums/abc',
            imageUrl: 'https://cdn.example.com/cover.jpg',
            imageAlt: 'Cover art',
            type: 'music.album',
            siteName: 'Koel',
            twitterCard: 'summary_large_image',
            locale: 'en_US',
        ));

        $this
            ->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertSee('<title>Album Title</title>', false)
            ->assertSee('<meta name="description" content="Album description">', false)
            ->assertSee('<link rel="canonical" href="http://localhost/albums/abc">', false)
            ->assertSee('<meta property="og:type" content="music.album">', false)
            ->assertSee('<meta property="og:title" content="Album Title">', false)
            ->assertSee('<meta property="og:description" content="Album description">', false)
            ->assertSee('<meta property="og:url" content="http://localhost/albums/abc">', false)
            ->assertSee('<meta property="og:image" content="https://cdn.example.com/cover.jpg">', false)
            ->assertSee('<meta property="og:image:alt" content="Cover art">', false)
            ->assertSee('<meta property="og:site_name" content="Koel">', false)
            ->assertSee('<meta property="og:locale" content="en_US">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertSee('<meta name="twitter:title" content="Album Title">', false)
            ->assertSee('<meta name="twitter:description" content="Album description">', false)
            ->assertSee('<meta name="twitter:image" content="https://cdn.example.com/cover.jpg">', false)
            ->assertSee('<meta name="twitter:image:alt" content="Cover art">', false);
    }

    #[Test]
    public function escapeResolverMetadataInTheHead(): void
    {
        $title = 'A <script>alert("title")</script> title';
        $description = 'A "quoted" <script>alert("description")</script> description';

        $this->registerResolver(SeoMetadata::make(title: $title, description: $description));

        $response = $this->withoutVite()->get('/')->assertOk();

        $response->assertSee($title);
        $response->assertSee($description);
        $response->assertDontSee($title, false);
        $response->assertDontSee($description, false);
    }

    #[Test]
    public function escapeTheTitleExactlyOnce(): void
    {
        $this->registerResolver(SeoMetadata::make(title: 'Rock & Roll <Live>'));

        $this
            ->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertSee('<title>Rock &amp; Roll &lt;Live&gt;</title>', false)
            ->assertDontSee('&amp;amp;', false);
    }

    #[Test]
    public function suppressResourceMetadataWhenItIsNotIndexable(): void
    {
        config(['koel.clean_urls.enabled' => true]);

        $this->registerResolver(SeoMetadata::make(
            title: 'Secret Title',
            description: 'Secret description',
            canonicalPath: '/secret',
            imageUrl: 'https://cdn.example.com/secret.jpg',
            imageAlt: 'Secret alt',
            type: 'music.song',
            siteName: 'Secret Site',
            twitterCard: 'summary',
            indexable: false,
        ));

        $this
            ->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('<title>' . e(config('app.name')) . '</title>', false)
            ->assertSee('<meta name="description" content="' . e(__('app.tagline')) . '">', false)
            ->assertDontSee('Secret Title', false)
            ->assertDontSee('Secret description', false)
            ->assertDontSee('Secret alt', false)
            ->assertDontSee('secret.jpg', false)
            ->assertDontSee('rel="canonical"', false)
            ->assertDontSee('og:', false)
            ->assertDontSee('twitter:', false);
    }

    #[Test]
    public function omitTheCanonicalWhenCleanUrlsAreDisabled(): void
    {
        config(['koel.clean_urls.enabled' => false]);

        $this->registerResolver(SeoMetadata::make(
            title: 'Album Title',
            description: 'Album description',
            canonicalPath: '/albums/abc',
        ));

        $this
            ->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertSee('<title>Album Title</title>', false)
            ->assertSee('<meta name="description" content="Album description">', false)
            ->assertSee('<meta property="og:title" content="Album Title">', false)
            ->assertDontSee('rel="canonical"', false)
            ->assertDontSee('property="og:url"', false);
    }

    private function registerResolver(?SeoMetadata $metadata, int $priority = 0): void
    {
        $resolver = new class($metadata) implements ResolvesSeoMetadata {
            public function __construct(
                private readonly ?SeoMetadata $metadata,
            ) {}

            public function resolve(Request $request): ?SeoMetadata
            {
                return $this->metadata;
            }
        };

        $this->app->make(SeoMetadataRegistry::class)->register($resolver, $priority);
    }
}
