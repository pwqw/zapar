<?php

namespace Tests\Unit\Features\ShareMetadata\Seo;

use App\Facades\Hooks;
use App\Features\ShareMetadata\Seo\ResourceType;
use App\Features\ShareMetadata\Seo\ShareMetadataResolver;
use App\Hooks\Filter;
use App\Hooks\HookRegistry;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ShareMetadataResolverTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();

        Hooks::swap(new HookRegistry());
    }

    #[Test]
    public function exposeTheDefaultShareableResourceTypes(): void
    {
        $resolver = $this->resolver();

        self::assertTrue($resolver->canBeShared(ResourceType::SONG));
        self::assertTrue($resolver->canBeShared(ResourceType::ALBUM));
        self::assertTrue($resolver->canBeShared(ResourceType::ARTIST));
        self::assertTrue($resolver->canBeShared(ResourceType::PODCAST));
        self::assertTrue($resolver->canBeShared(ResourceType::EPISODE));
        self::assertTrue($resolver->canBeShared(ResourceType::RADIO_STATION));
        self::assertTrue($resolver->canBeShared(ResourceType::DOCUMENT));
        self::assertFalse($resolver->canBeShared(ResourceType::PLAYLIST));
    }

    #[Test]
    public function restrictTheShareableResourceTypesThroughTheFilter(): void
    {
        $handle = add_filter(Filter::RESOURCE_CAN_BE_SHARED, static fn (array $types): array => array_values(array_filter(
            $types,
            static fn (ResourceType $type): bool => $type !== ResourceType::PODCAST,
        )));

        self::assertFalse($this->resolver()->canBeShared(ResourceType::PODCAST));

        remove_filter($handle);

        self::assertTrue($this->resolver()->canBeShared(ResourceType::PODCAST));
    }

    private function resolver(): ShareMetadataResolver
    {
        return $this->app->make(ShareMetadataResolver::class);
    }
}
