<?php

namespace App\Features\ShareMetadata\Csp;

use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Uri;
use Throwable;

final class ShareMetadataCsp
{
    public function __construct(
        #[Config('app.url')]
        private readonly ?string $appUrl,
        #[Config('filesystems.disks.images.url')]
        private readonly ?string $imageStorageUrl = null,
        #[Config('koel.cdn.url')]
        private readonly ?string $cdnUrl = null,
    ) {}

    /**
     * @return list<string>
     */
    public function imageSources(): array
    {
        $origins = ["'self'"];

        foreach ([$this->appUrl, $this->imageStorageUrl, $this->cdnUrl] as $url) {
            $origin = self::originOf($url);

            if ($origin !== null) {
                $origins[] = $origin;
            }
        }

        return array_values(array_unique($origins));
    }

    /**
     * @return ?string the exact `scheme://host[:port]` origin, or null when the URL is not a usable web URL
     */
    private static function originOf(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        try {
            $uri = Uri::of($url);
        } catch (Throwable) {
            return null;
        }

        $scheme = strtolower((string) $uri->scheme());
        $host = strtolower((string) $uri->host());

        if ($host === '' || str_contains($host, '*') || !in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $port = $uri->port();

        return $port === null ? sprintf('%s://%s', $scheme, $host) : sprintf('%s://%s:%d', $scheme, $host, $port);
    }
}
