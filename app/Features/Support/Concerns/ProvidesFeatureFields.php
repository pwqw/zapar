<?php

namespace App\Features\Support\Concerns;

use App\Features\Support\ResourceFieldRegistry;

/**
 * Lets a JSON resource expose the fields feature modules registered for it.
 */
trait ProvidesFeatureFields
{
    /**
     * @return array<string, mixed>
     */
    protected function featureFields(mixed $user, bool $embedding): array
    {
        return app(ResourceFieldRegistry::class)->resolve(static::class, $this->resource, $user, $embedding);
    }
}
