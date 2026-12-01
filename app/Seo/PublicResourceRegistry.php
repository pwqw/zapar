<?php

namespace App\Seo;

use App\Seo\Contracts\ResolvesPublicResource;
use Illuminate\Database\Eloquent\Model;

class PublicResourceRegistry
{
    /** @var array<string, ResolvesPublicResource> */
    private array $resolvers = [];

    public function register(ResolvesPublicResource $resolver): void
    {
        $this->resolvers[$resolver->resourceType()] = $resolver;
    }

    public function findPublic(string $resourceType, string $id): ?Model
    {
        return ($this->resolvers[$resourceType] ?? null)?->findPublic($id);
    }
}
