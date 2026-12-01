<?php

namespace App\Seo;

use App\Seo\Resources\AlbumResourceResolver;
use App\Seo\Resources\ArtistResourceResolver;
use App\Seo\Resources\SongResourceResolver;
use Illuminate\Support\ServiceProvider;

class SeoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SeoMetadataRegistry::class);
        $this->app->singleton(PublicResourceRegistry::class);
        $this->app->scoped(SeoHeadRenderer::class);
        $this->app->singleton(CanonicalUrlBuilder::class);
    }

    public function boot(
        PublicResourceRegistry $publicResourceRegistry,
        SongResourceResolver $songResourceResolver,
        AlbumResourceResolver $albumResourceResolver,
        ArtistResourceResolver $artistResourceResolver,
    ): void {
        $publicResourceRegistry->register($songResourceResolver);
        $publicResourceRegistry->register($albumResourceResolver);
        $publicResourceRegistry->register($artistResourceResolver);
    }
}
