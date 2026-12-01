<?php

namespace Tests\Unit\Features\Support;

use App\Features\Support\ResourceFieldRegistry;
use App\Http\Resources\AlbumResource;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ResourceFieldRegistryTest extends TestCase
{
    #[Test]
    public function resolvesTheFieldsRegisteredForAResource(): void
    {
        $registry = new ResourceFieldRegistry();
        $registry->register(AlbumResource::class, 'can_do_something', static fn (mixed $model): bool => true);

        self::assertSame(['can_do_something' => true], $registry->resolve(AlbumResource::class, null, null, false));
    }

    #[Test]
    public function leavesRegisteredFieldsOutOfEmbedsUnlessTheyOptIn(): void
    {
        $registry = new ResourceFieldRegistry();
        $registry->register(AlbumResource::class, 'embed_safe', static fn (): string => 'included', inEmbeds: true);
        $registry->register(AlbumResource::class, 'not_embed_safe', static fn (): string => 'excluded');

        self::assertSame(['embed_safe' => 'included'], $registry->resolve(AlbumResource::class, null, null, true));
    }

    #[Test]
    public function ignoresResourcesNobodyRegistered(): void
    {
        self::assertSame([], (new ResourceFieldRegistry())->resolve(AlbumResource::class, null, null, false));
    }
}
