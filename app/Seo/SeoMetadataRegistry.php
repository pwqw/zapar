<?php

namespace App\Seo;

use App\Seo\Contracts\ResolvesSeoMetadata;
use App\Values\Seo\SeoMetadata;
use Illuminate\Http\Request;

class SeoMetadataRegistry
{
    /** @var array<int, list<ResolvesSeoMetadata>> */
    private array $resolvers = [];

    public function register(ResolvesSeoMetadata $resolver, int $priority = 0): void
    {
        $this->resolvers[$priority][] = $resolver;

        krsort($this->resolvers);
    }

    public function resolveFor(Request $request): ?SeoMetadata
    {
        foreach ($this->resolvers as $resolversAtPriority) {
            foreach ($resolversAtPriority as $resolver) {
                $metadata = $resolver->resolve($request);

                if ($metadata !== null) {
                    return $metadata;
                }
            }
        }

        return null;
    }
}
