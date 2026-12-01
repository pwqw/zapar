<?php

namespace App\Seo;

use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Uri;

class CanonicalUrlBuilder
{
    public function __construct(
        #[Config('koel.clean_urls.enabled')]
        private readonly bool $cleanUrlsEnabled,
    ) {}

    public function forPath(?string $path): ?string
    {
        if (!$this->cleanUrlsEnabled || $path === null) {
            return null;
        }

        $normalizedPath = (string) Uri::of(ltrim($path, '/'))->path();
        $segments = array_values(array_filter(
            explode('/', $normalizedPath),
            static fn (string $segment): bool => $segment !== '',
        ));

        return app_url(implode('/', $segments));
    }
}
