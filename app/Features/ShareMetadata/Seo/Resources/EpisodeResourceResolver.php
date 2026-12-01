<?php

namespace App\Features\ShareMetadata\Seo\Resources;

use App\Features\ShareMetadata\Seo\ResourceExistence;
use App\Features\ShareMetadata\Seo\ResourceType;
use App\Models\Song;
use App\Seo\Contracts\ResolvesPublicResource;

final readonly class EpisodeResourceResolver implements ResolvesPublicResource
{
    public function __construct(
        private ResourceExistence $resourceExistence,
    ) {}

    public function findPublic(string $id): ?Song
    {
        return $this->resourceExistence->findEpisode($id);
    }

    public function resourceType(): string
    {
        return ResourceType::EPISODE->value;
    }
}
