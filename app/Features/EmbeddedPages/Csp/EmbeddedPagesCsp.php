<?php

namespace App\Features\EmbeddedPages\Csp;

use App\Services\SettingService;
use Illuminate\Support\Uri;
use Throwable;

final class EmbeddedPagesCsp
{
    public function __construct(
        private readonly SettingService $settingService,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public function directives(): array
    {
        $origins = $this->frameSources();

        if (!$origins) {
            return [];
        }

        return ['frame-src' => $origins];
    }

    /**
     * @return list<string>
     */
    public function frameSources(): array
    {
        try {
            /** @var list<array{title: string, slug: string, embed_url: ?string, back_url: ?string}> $pages */
            $pages = $this->settingService->settingGroup('embedded-pages')->read()['pages'];
        } catch (Throwable) {
            return [];
        }

        $origins = [];

        foreach ($pages as $page) {
            $embedUrl = $page['embed_url'] ?? null;

            if (!is_string($embedUrl)) {
                continue;
            }

            $origin = self::originOf($embedUrl);

            if ($origin !== null) {
                $origins[] = $origin;
            }
        }

        return array_values(array_unique($origins));
    }

    /**
     * @return ?string the exact `scheme://host[:port]` origin, or null when the URL is not a usable web URL
     */
    private static function originOf(string $url): ?string
    {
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
