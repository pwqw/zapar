<?php

namespace App\Features\ShareMetadata;

use App\Features\ShareMetadata\Csp\ShareMetadataCsp;
use App\Features\ShareMetadata\Seo\Resources\EpisodeResourceResolver;
use App\Features\ShareMetadata\Seo\Resources\PodcastResourceResolver;
use App\Features\ShareMetadata\Seo\Resources\RadioStationResourceResolver;
use App\Features\ShareMetadata\Seo\ShareMetadataResolver;
use App\Features\Support\Csp\CspDirectiveRegistry;
use App\Features\Support\FeatureServiceProvider as BaseFeatureServiceProvider;
use App\Seo\PublicResourceRegistry;
use App\Seo\SeoMetadataRegistry;

class FeatureServiceProvider extends BaseFeatureServiceProvider
{
    private const int SEO_PRIORITY = 10;

    /** @inheritdoc */
    public function cspDirectives(CspDirectiveRegistry $registry): void
    {
        $registry->register($this->slug(), 'img-src', $this->app->make(ShareMetadataCsp::class)->imageSources());
    }

    protected function bootFeature(): void
    {
        parent::bootFeature();

        $publicResources = $this->app->make(PublicResourceRegistry::class);

        $resolvers = [
            PodcastResourceResolver::class,
            EpisodeResourceResolver::class,
            RadioStationResourceResolver::class,
        ];

        foreach ($resolvers as $resolver) {
            $publicResources->register($this->app->make($resolver));
        }

        $this->app->make(SeoMetadataRegistry::class)->register(
            $this->app->make(ShareMetadataResolver::class),
            self::SEO_PRIORITY,
        );
    }
}
