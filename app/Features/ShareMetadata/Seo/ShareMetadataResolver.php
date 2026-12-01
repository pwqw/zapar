<?php

namespace App\Features\ShareMetadata\Seo;

use App\Features\Branding\Services\BrandingIdentityService;
use App\Hooks\Filter;
use App\Seo\Contracts\ResolvesSeoMetadata;
use App\Values\Seo\SeoMetadata;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

/**
 * @phpstan-import-type BrandIdentity from MetadataTags
 */
final readonly class ShareMetadataResolver implements ResolvesSeoMetadata
{
    /** @var list<ResourceType> */
    private const array DEFAULT_SHAREABLE_TYPES = [
        ResourceType::SONG,
        ResourceType::ALBUM,
        ResourceType::ARTIST,
        ResourceType::PODCAST,
        ResourceType::EPISODE,
        ResourceType::RADIO_STATION,
        ResourceType::DOCUMENT,
    ];

    public function __construct(
        private BrandingIdentityService $brandingIdentityService,
        private MetadataTags $metadataTags,
        private ShareableMetadataBuilder $metadataBuilder,
    ) {}

    public function resolve(Request $request): ?SeoMetadata
    {
        $resourcePath = ResourcePath::fromRequest($request);

        if ($resourcePath === null) {
            return null;
        }

        /** @var BrandIdentity $brand */
        $brand = $this->brandingIdentityService->resolved();

        return $this->canBeShared($resourcePath->type)
            ? $this->metadataBuilder->for($resourcePath, $brand)
            : $this->metadataTags->generic($resourcePath, $brand);
    }

    public function canBeShared(ResourceType $type): bool
    {
        /** @var mixed $types */
        $types = apply_filters(Filter::RESOURCE_CAN_BE_SHARED, self::DEFAULT_SHAREABLE_TYPES);

        return in_array($type, Arr::wrap($types), true);
    }
}
