<?php

namespace App\Features\ShareMetadata\Seo\Resources;

use App\Features\ShareMetadata\Seo\ResourceExistence;
use App\Features\ShareMetadata\Seo\ResourceType;
use App\Models\RadioStation;
use App\Seo\Contracts\ResolvesPublicResource;

final readonly class RadioStationResourceResolver implements ResolvesPublicResource
{
    public function __construct(
        private ResourceExistence $resourceExistence,
    ) {}

    public function findPublic(string $id): ?RadioStation
    {
        return $this->resourceExistence->findPublicRadioStation($id);
    }

    public function resourceType(): string
    {
        return ResourceType::RADIO_STATION->value;
    }
}
