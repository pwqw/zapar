<?php

namespace App\Features\ShareMetadata\Seo\Resources;

use App\Features\ShareMetadata\Seo\ResourceExistence;
use App\Features\ShareMetadata\Seo\ResourceType;
use App\Models\Podcast;
use App\Seo\Contracts\ResolvesPublicResource;

final readonly class PodcastResourceResolver implements ResolvesPublicResource
{
    public function __construct(
        private ResourceExistence $resourceExistence,
    ) {}

    public function findPublic(string $id): ?Podcast
    {
        return $this->resourceExistence->findPodcast($id);
    }

    public function resourceType(): string
    {
        return ResourceType::PODCAST->value;
    }
}
